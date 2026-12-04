<?php

namespace App\Services\Payments;

use App\Models\User;
use App\Services\ConsultationWorkflow;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaidConsultations
{
    public function __construct(private XenditClient $client, private ConsultationPaymentLedger $ledger) {}

    public function enabled(): bool
    {
        $fee = $this->fee();
        $share = (int) config('xendit.doctor_fee_minor');

        return $this->client->enabled() && app(ConsultationWorkflow::class)->enabled()
            && config('xendit.paid_rehearsal') && $fee > 0 && $fee <= 10000000
            && $share > 0 && $share <= $fee;
    }

    public function fee(): int
    {
        return (int) config('xendit.consultation_fee_minor');
    }

    public function start(User $patient, int $id): string
    {
        abort_unless($this->enabled(), 503);
        $visit = app(ConsultationWorkflow::class)->participant($patient, $id);
        abort_unless($patient->role === 'patient' && $visit->status === 'awaiting_payment' && $visit->amount_minor > 0, 409);
        $existing = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        if ($existing) {
            abort_unless($existing->state === 'awaiting_authorization' && $existing->encrypted_checkout, 409);

            return $this->client->checkoutUrl(Crypt::decryptString($existing->encrypted_checkout));
        }
        abort_unless((int) config('xendit.doctor_fee_minor') <= (int) $visit->amount_minor, 409);
        $payment = $this->ledger->reserve($patient, $id, (int) $visit->amount_minor);
        DB::table('consultation_payments')->where('consultation_id', $id)->update([
            'doctor_fee_minor' => (int) config('xendit.doctor_fee_minor'),
        ]);
        // No medical data is sent to the payment provider.
        $session = $this->client->authorizeNewCard($payment->reference, (int) $payment->amount_minor, [
            'reference_id' => 'sinichi-patient-'.$patient->id,
            'type' => 'INDIVIDUAL',
            'email' => $patient->email,
            'individual_detail' => ['given_names' => Str::limit(trim($patient->name), 100, '')],
        ]);
        $this->assertSession($payment, $session);
        if (($session['status'] ?? null) !== 'ACTIVE') {
            throw new XenditUnavailable;
        }
        $url = $this->client->checkoutUrl($session['payment_link_url'] ?? null);
        $updated = DB::table('consultation_payments')->where('consultation_id', $id)->where('state', 'creating')->update([
            'state' => 'awaiting_authorization',
            'session_id' => $this->client->identifier($session['payment_session_id'] ?? null),
            'customer_id' => $this->client->identifier($session['customer_id'] ?? null),
            'encrypted_checkout' => Crypt::encryptString($url), 'updated_at' => now(),
        ]);
        abort_unless($updated === 1, 409);

        return $url;
    }

    public function reconcile(int $id): void
    {
        abort_unless($this->enabled(), 503);
        $row = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        if (! $row) {
            return;
        }
        if ($row->state === 'awaiting_authorization' && $row->session_id) {
            $session = $this->client->session($row->session_id);
            $this->assertSession($row, $session);
            if (($session['payment_session_id'] ?? null) !== $row->session_id || ($session['customer_id'] ?? null) !== $row->customer_id) {
                throw new XenditUnavailable;
            }
            if (($session['status'] ?? null) === 'COMPLETED') {
                $requestId = $this->client->identifier($session['payment_request_id'] ?? null);
                $paymentId = $this->client->identifier($session['payment_id'] ?? null);
                DB::table('consultation_payments')->where('consultation_id', $id)->where('state', 'awaiting_authorization')
                    ->whereNull('payment_request_id')->update(['payment_request_id' => $requestId, 'updated_at' => now()]);
                $this->ledger->reconcile($id, $paymentId);
            } elseif (in_array($session['status'] ?? null, ['EXPIRED', 'CANCELED'], true)) {
                DB::transaction(function () use ($id): void {
                    DB::table('consultations')->where('id', $id)->lockForUpdate()->first();
                    $changed = DB::table('consultation_payments')->where('consultation_id', $id)->where('state', 'awaiting_authorization')
                        ->update(['state' => 'released', 'released_at' => now(), 'encrypted_checkout' => null, 'updated_at' => now()]);
                    if ($changed) {
                        DB::table('consultations')->where('id', $id)->where('status', 'awaiting_payment')->update(['status' => 'expired', 'closed_at' => now(), 'payment_status' => 'released', 'updated_at' => now()]);
                    }
                });
            }
        } elseif ($row->payment_id && in_array($row->state, ['authorized', 'capture_requested', 'release_pending', 'release_requested'], true)) {
            $this->ledger->reconcile($id, $row->payment_id);
        }
        // Claim only after verified provider reconciliation.
        $row = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        $visit = DB::table('consultations')->where('id', $id)->first();
        if ($row->state === 'authorized' && $visit->status === 'completed') {
            $this->ledger->captureCompleted($id);
        } elseif (in_array($row->state, ['authorized', 'release_pending'], true) && in_array($visit->status, ['cancelled', 'expired', 'interrupted'], true)) {
            $this->ledger->releaseClosed($id);
        }
    }

    public function sweep(): void
    {
        if (! $this->enabled()) {
            return;
        }
        $rows = DB::table('consultation_payments')->whereIn('state', ['awaiting_authorization', 'authorized', 'capture_requested', 'release_pending', 'release_requested'])
            ->orderByRaw('CASE WHEN last_checked_at IS NULL THEN 0 ELSE 1 END')->orderBy('last_checked_at')->limit(10)->get(['consultation_id']);
        foreach ($rows as $row) {
            DB::table('consultation_payments')->where('consultation_id', $row->consultation_id)->update(['last_checked_at' => now()]);
            try {
                $this->reconcile($row->consultation_id);
            } catch (XenditUnavailable|\Symfony\Component\HttpKernel\Exception\HttpException) {
                // Ambiguous mutations remain claimed. Only GET is retried.
                // No sensitive gateway payload is logged.
            }
        }
    }

    private function assertSession(object $row, array $session): void
    {
        if (($session['reference_id'] ?? null) !== $row->reference || ($session['business_id'] ?? null) !== config('xendit.business_id')
            || ($session['country'] ?? null) !== 'PH' || ($session['currency'] ?? null) !== 'PHP'
            || ($session['session_type'] ?? null) !== 'PAY' || ($session['capture_method'] ?? null) !== 'MANUAL'
            || ! is_numeric($session['amount'] ?? null) || abs((float) $session['amount'] * 100 - (int) $row->amount_minor) > 0.00001) {
            throw new XenditUnavailable;
        }
    }
}

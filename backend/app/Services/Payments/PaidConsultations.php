<?php

namespace App\Services\Payments;

use App\Models\ConsultationPayment;
use App\Models\User;
use App\Services\ConsultationWorkflow;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaidConsultations
{
    public function __construct(private XenditClient $client) {}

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

    public function start(User $patient, int $id, bool $saved = false, ?string $expectedCardReference = null): ?string
    {
        abort_unless($this->enabled(), 503);
        $visit = app(ConsultationWorkflow::class)->participant($patient, $id);
        abort_unless($patient->role === 'patient' && $visit->status === 'awaiting_payment' && $visit->amount_minor > 0, 409);
        $existing = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        if ($existing) {
            abort_unless($existing->state === 'awaiting_authorization', 409);
            if ($existing->saved_token_digest) {
                $this->reconcile($id);
                $existing = DB::table('consultation_payments')->where('consultation_id', $id)->first();

                return $existing->state === 'awaiting_authorization' && $existing->encrypted_checkout
                    ? $this->client->authenticationUrl(Crypt::decryptString($existing->encrypted_checkout)) : null;
            }
            abort_unless($existing->encrypted_checkout, 409);

            return $this->client->checkoutUrl(Crypt::decryptString($existing->encrypted_checkout));
        }
        abort_unless((int) config('xendit.doctor_fee_minor') <= (int) $visit->amount_minor, 409);
        if ($saved) {
            return $this->startSaved($patient, $visit, $expectedCardReference);
        }
        $payment = ConsultationPayment::reserve($patient, $id, (int) $visit->amount_minor);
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

    public function savedCard(User $patient): ?object
    {
        if (! $this->enabled() || ! config('xendit.saved_card_rehearsal') || $patient->role !== 'patient'
            || ! $patient->email_verified_at) {
            return null;
        }

        return DB::table('patient_payment_preferences')->where('user_id', $patient->id)
            ->where('state', 'saved')->whereIn('network', ['VISA', 'MASTERCARD'])
            ->whereNotNull('encrypted_token')->whereNotNull('token_digest')->whereNotNull('customer_id')->first();
    }

    private function startSaved(User $patient, object $visit, ?string $expectedCardReference): ?string
    {
        $card = $this->savedCard($patient);
        abort_unless($card && (is_string($expectedCardReference) && hash_equals($card->reference, $expectedCardReference)), 409);
        $tokenId = $this->client->identifier(Crypt::decryptString($card->encrypted_token));
        $digest = hash_hmac('sha256', $tokenId, config('app.key'));
        $token = $this->client->token($tokenId);
        if (! hash_equals($card->token_digest, $digest)
            || ($token['payment_token_id'] ?? null) !== $tokenId
            || ($token['customer_id'] ?? null) !== $card->customer_id
            || ($token['business_id'] ?? null) !== config('xendit.business_id')
            || ($token['status'] ?? null) !== 'ACTIVE' || ($token['channel_code'] ?? null) !== 'CARDS'
            || ($token['country'] ?? null) !== 'PH' || ($token['currency'] ?? null) !== 'PHP'
            || strtoupper((string) data_get($token, 'channel_properties.card_details.network')) !== $card->network) {
            throw new XenditUnavailable;
        }
        $payment = ConsultationPayment::reserve($patient, $visit->id, (int) $visit->amount_minor);
        DB::table('consultation_payments')->where('consultation_id', $visit->id)->update([
            'saved_token_digest' => $digest, 'customer_id' => $card->customer_id,
            'doctor_fee_minor' => (int) config('xendit.doctor_fee_minor'), 'updated_at' => now(),
        ]);
        $payment = DB::table('consultation_payments')->where('consultation_id', $visit->id)->first();
        $request = $this->client->authorizeSavedCard($payment->reference, $tokenId, (int) $payment->amount_minor);
        $this->assertSavedRequest($payment, $request);
        $requestId = $this->client->identifier($request['payment_request_id'] ?? null);
        // Persist the verified ID before inspecting any redirect or status.
        $updated = DB::table('consultation_payments')->where('consultation_id', $visit->id)->where('state', 'creating')->update([
            'payment_request_id' => $requestId, 'state' => 'awaiting_authorization', 'updated_at' => now(),
        ]);
        abort_unless($updated === 1, 409);
        $this->reconcile($visit->id);
        $payment = DB::table('consultation_payments')->where('consultation_id', $visit->id)->first();

        return $payment->state === 'awaiting_authorization' && $payment->encrypted_checkout
            ? $this->client->authenticationUrl(Crypt::decryptString($payment->encrypted_checkout)) : null;
    }

    private function assertSavedRequest(object $row, array $request): void
    {
        $token = $this->client->identifier($request['payment_token_id'] ?? null);
        if (! hash_equals($row->saved_token_digest, hash_hmac('sha256', $token, config('app.key')))
            || ($request['reference_id'] ?? null) !== $row->reference
            || ($request['business_id'] ?? null) !== config('xendit.business_id')
            || ($request['customer_id'] ?? null) !== $row->customer_id
            || ($row->payment_request_id && ($request['payment_request_id'] ?? null) !== $row->payment_request_id)
            || ($request['type'] ?? null) !== 'PAY' || ($request['channel_code'] ?? null) !== 'CARDS'
            || ($request['country'] ?? null) !== 'PH' || ($request['currency'] ?? null) !== 'PHP'
            || ($request['capture_method'] ?? null) !== 'MANUAL'
            || ! is_numeric($request['request_amount'] ?? null)
            || abs((float) $request['request_amount'] * 100 - (int) $row->amount_minor) > 0.00001) {
            throw new XenditUnavailable;
        }
    }

    private function reconcileSaved(object $row): void
    {
        $request = $this->client->paymentRequest($row->payment_request_id);
        $this->assertSavedRequest($row, $request);
        $status = $request['status'] ?? null;
        if ($status === 'AUTHORIZED') {
            ConsultationPayment::reconcile($row->consultation_id, $this->client->identifier($request['latest_payment_id'] ?? null));
        } elseif ($status === 'REQUIRES_ACTION') {
            $actions = array_values(array_filter($request['actions'] ?? [], fn ($action) => is_array($action)
                && ($action['type'] ?? null) === 'REDIRECT_CUSTOMER' && ($action['descriptor'] ?? null) === 'WEB_URL'));
            if (count($actions) !== 1) {
                throw new XenditUnavailable;
            }
            $url = $this->client->authenticationUrl($actions[0]['value'] ?? null);
            DB::table('consultation_payments')->where('consultation_id', $row->consultation_id)->where('state', 'awaiting_authorization')
                ->update(['encrypted_checkout' => Crypt::encryptString($url), 'updated_at' => now()]);
        } elseif (in_array($status, ['FAILED', 'CANCELED', 'EXPIRED'], true)) {
            // Provider-confirmed terminal request; no hold may be dispatched.
            DB::transaction(function () use ($row, $status): void {
                DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();
                DB::table('consultations')->where('id', $row->consultation_id)->lockForUpdate()->first();
                $state = $status === 'FAILED' ? 'failed' : 'released';
                $changed = DB::table('consultation_payments')->where('consultation_id', $row->consultation_id)->where('state', 'awaiting_authorization')
                    ->update(['state' => $state, 'encrypted_checkout' => null, 'released_at' => $state === 'released' ? now() : null, 'updated_at' => now()]);
                if ($changed) {
                    DB::table('consultations')->where('id', $row->consultation_id)->whereIn('status', ['awaiting_payment', 'cancelled', 'expired'])
                        ->update(['payment_status' => $state, 'updated_at' => now()]);
                    DB::table('consultations')->where('id', $row->consultation_id)->where('status', 'awaiting_payment')
                        ->update(['status' => 'cancelled', 'closed_at' => now(), 'updated_at' => now()]);
                }
            }, attempts: 3);
        } elseif (in_array($status, ['PENDING', 'ACCEPTING_PAYMENTS'], true)) {
            DB::table('consultation_payments')->where('consultation_id', $row->consultation_id)->where('state', 'awaiting_authorization')
                ->update(['encrypted_checkout' => null, 'updated_at' => now()]);
        } else {
            // Unexpected automatic capture or unknown response: operator review.
            throw new XenditUnavailable;
        }
    }

    public function recoverCreating(string $reference, string $providerId): void
    {
        abort_unless($this->enabled(), 503);
        $row = DB::table('consultation_payments')->where('reference', $reference)->where('state', 'creating')->first();
        abort_unless($row && $row->consented_at && ! $row->session_id && ! $row->payment_request_id
            && $row->doctor_fee_minor > 0 && $row->doctor_fee_minor <= $row->amount_minor, 409);
        $visit = DB::table('consultations')->where('id', $row->consultation_id)->first();
        abort_unless($visit && (int) $visit->amount_minor === (int) $row->amount_minor, 409);
        $patient = User::find($visit->patient_id);
        abort_unless($patient && $patient->role === 'patient' && $patient->email_verified_at, 409);

        if ($row->saved_token_digest) {
            abort_unless(config('xendit.saved_card_rehearsal') && $row->customer_id, 409);
            $request = $this->client->paymentRequest($providerId);
            $this->assertSavedRequest($row, $request);
            if (($request['payment_request_id'] ?? null) !== $providerId
                || ! in_array($request['status'] ?? null, ['AUTHORIZED', 'REQUIRES_ACTION', 'PENDING', 'ACCEPTING_PAYMENTS', 'FAILED', 'CANCELED', 'EXPIRED'], true)) {
                throw new XenditUnavailable;
            }
            $fields = ['payment_request_id' => $providerId];
        } else {
            $session = $this->client->session($providerId);
            $this->assertSession($row, $session);
            if (($session['payment_session_id'] ?? null) !== $providerId
                || ! in_array($session['status'] ?? null, ['ACTIVE', 'COMPLETED', 'EXPIRED', 'CANCELED'], true)) {
                throw new XenditUnavailable;
            }
            $customerId = $this->client->identifier($session['customer_id'] ?? null);
            $this->client->assertCustomer($customerId, $patient->id);
            $checkout = ($session['status'] === 'ACTIVE' && $visit->status === 'awaiting_payment')
                ? Crypt::encryptString($this->client->checkoutUrl($session['payment_link_url'] ?? null)) : null;
            $fields = ['session_id' => $providerId, 'customer_id' => $customerId, 'encrypted_checkout' => $checkout];
        }

        $updated = DB::table('consultation_payments')->where('consultation_id', $row->consultation_id)
            ->where('reference', $reference)->where('state', 'creating')->whereNull('session_id')->whereNull('payment_request_id')
            ->update($fields + ['state' => 'awaiting_authorization', 'updated_at' => now()]);
        abort_unless($updated === 1, 409);
        // No provider mutation here. The existing reconciliation and ledger enforce
        // consultation state, authorization, capture and release rules on the next check.
    }

    public function reconcile(int $id): void
    {
        abort_unless($this->enabled(), 503);
        $row = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        if (! $row) {
            return;
        }
        if ($row->state === 'creating') {
            // An ambiguous provider mutation must be reconciled before any further payment.
            throw new XenditUnavailable;
        }
        if ($row->state === 'awaiting_authorization' && $row->saved_token_digest && $row->payment_request_id) {
            $this->reconcileSaved($row);
        } elseif ($row->state === 'awaiting_authorization' && $row->session_id) {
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
                ConsultationPayment::reconcile($id, $paymentId);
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
            ConsultationPayment::reconcile($id, $row->payment_id);
        }
        // Claim only after verified provider reconciliation.
        $row = DB::table('consultation_payments')->where('consultation_id', $id)->first();
        $visit = DB::table('consultations')->where('id', $id)->first();
        if ($row->state === 'authorized' && $visit->status === 'completed') {
            ConsultationPayment::captureCompleted($id);
        } elseif (in_array($row->state, ['authorized', 'release_pending'], true) && in_array($visit->status, ['cancelled', 'expired', 'interrupted'], true)) {
            ConsultationPayment::releaseClosed($id);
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

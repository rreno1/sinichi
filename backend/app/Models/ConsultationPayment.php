<?php

namespace App\Models;

use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditClient;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Prepared domain boundary for the paid consultation release.
 * No route or scheduler initiates money movement. Provider I/O is outside the
 * transaction; claimed mutations are never automatically retried.
 */
class ConsultationPayment extends Model
{
    protected $primaryKey = 'consultation_id';

    public $incrementing = false;

    protected $fillable = ['consultation_id', 'reference', 'amount_minor', 'currency', 'state', 'consented_at', 'created_at', 'updated_at'];

    protected $hidden = ['customer_id', 'payment_request_id', 'payment_id', 'session_id', 'encrypted_checkout', 'saved_token_digest'];

    public static function reserve(User $patient, int $consultation, int $expectedMinor): object
    {
        abort_unless(app(XenditClient::class)->enabled(), 503);

        return DB::transaction(function () use ($patient, $consultation, $expectedMinor): object {
            $row = DB::table('consultations')->where('id', $consultation)->lockForUpdate()->first();
            abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null
                && $row && $row->patient_id === $patient->id, 404);
            abort_unless($row->status === 'awaiting_payment' && $row->amount_minor > 0
                && (int) $row->amount_minor === $expectedMinor, 409);
            abort_if(self::query()->whereKey($consultation)->exists(), 409);
            self::create([
                'consultation_id' => $consultation, 'reference' => (string) Str::uuid(),
                'amount_minor' => $row->amount_minor, 'currency' => 'PHP',
                'state' => 'creating', 'consented_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return self::query()->whereKey($consultation)->first();
        }, attempts: 3);
    }

    public static function attachRequest(int $consultation, string $reference, string $requestId, string $customerId): void
    {
        $requestId = app(XenditClient::class)->identifier($requestId);
        $customerId = app(XenditClient::class)->identifier($customerId);
        $updated = self::query()->whereKey($consultation)
            ->where('reference', $reference)->where('state', 'creating')->update([
                'state' => 'awaiting_authorization', 'payment_request_id' => $requestId,
                'customer_id' => $customerId, 'updated_at' => now(),
            ]);
        abort_unless($updated === 1, 409);
    }

    public static function reconcile(int $consultation, string $providerPaymentId): void
    {
        // The ID must be sourced from an authenticated provider response or
        // callback. No callback status or amount is accepted without GET.
        $provider = app(XenditClient::class)->payment($providerPaymentId);
        DB::transaction(function () use ($consultation, $provider, $providerPaymentId): void {
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();
            $visit = DB::table('consultations')->where('id', $consultation)->lockForUpdate()->first();
            $payment = self::query()->whereKey($consultation)->lockForUpdate()->first();
            abort_unless($visit && $payment, 404);
            self::assertPayment($payment, $provider, $providerPaymentId);
            $status = $provider['status'] ?? null;

            if ($status === 'AUTHORIZED' && $payment->state === 'awaiting_authorization') {
                // Never dispatch an abandoned or changed consultation.
                $expired = ($payment->session_id || $payment->saved_token_digest) && $visit->requested_at < now()->subMinutes(15)->toDateTimeString();
                $state = $visit->status === 'awaiting_payment' && ! $expired ? 'authorized' : 'release_pending';
                if ($expired && $visit->status === 'awaiting_payment') {
                    DB::table('consultations')->where('id', $consultation)->update(['status' => 'expired', 'closed_at' => now(), 'updated_at' => now()]);
                }
                self::updateLedger($consultation, [
                    'payment_id' => $providerPaymentId, 'authorized_at' => now(), 'state' => $state, 'encrypted_checkout' => null,
                ]);
                if ($state === 'authorized') {
                    $fields = ['payment_status' => 'authorized', 'updated_at' => now()];
                    if (($payment->session_id || $payment->saved_token_digest) && $payment->doctor_fee_minor && app(PaidConsultations::class)->enabled()) {
                        $fields += ['status' => 'queued', 'requested_at' => now()];
                    }
                    DB::table('consultations')->where('id', $consultation)->update($fields);
                }

                return;
            }
            if ($status === 'SUCCEEDED' && in_array($payment->state, ['capture_requested', 'captured'], true)) {
                $total = 0;
                $seen = [];
                foreach ($provider['captures'] ?? [] as $capture) {
                    $id = app(XenditClient::class)->identifier($capture['capture_id'] ?? null);
                    if (isset($seen[$id])) {
                        throw new XenditUnavailable;
                    }
                    $seen[$id] = true;
                    $total += self::minor($capture['capture_amount'] ?? null);
                }
                if ($total !== (int) $payment->amount_minor || $visit->status !== 'completed' || ! $visit->completed_at || ! $visit->ready_at) {
                    throw new XenditUnavailable;
                }
                self::updateLedger($consultation, ['state' => 'captured', 'captured_at' => $payment->captured_at ?? now()]);
                DB::table('consultations')->where('id', $consultation)->update(['payment_status' => 'captured', 'updated_at' => now()]);
                if ($payment->doctor_fee_minor && $visit->doctor_id && (int) $payment->doctor_fee_minor <= (int) $payment->amount_minor) {
                    DoctorEarning::query()->insertOrIgnore([
                        'consultation_id' => $consultation, 'doctor_id' => $visit->doctor_id,
                        'amount_minor' => $payment->doctor_fee_minor, 'currency' => 'PHP',
                        'state' => 'sandbox_pending_settlement', 'created_at' => now(),
                    ]);
                }

                return;
            }
            if (in_array($status, ['CANCELED', 'EXPIRED', 'FAILED'], true) && ! in_array($payment->state, ['captured', 'released'], true)) {
                $state = in_array($status, ['CANCELED', 'EXPIRED'], true) ? 'released' : 'failed';
                self::updateLedger($consultation, [
                    'state' => $state, 'payment_id' => $providerPaymentId,
                    'released_at' => $state === 'released' ? now() : null,
                ]);
                $fields = ['payment_status' => $state, 'updated_at' => now()];
                if (in_array($visit->status, ['awaiting_payment', 'queued'], true)) {
                    $fields += ['status' => 'cancelled', 'closed_at' => now()];
                }
                DB::table('consultations')->where('id', $consultation)->update($fields);
            }
        }, attempts: 3);
    }

    public static function captureCompleted(int $consultation): void
    {
        $payment = self::claim($consultation, true);
        // If the request fails or times out, leave the claim intact; an
        // authenticated GET/reconciliation is required before operator retry.
        app(XenditClient::class)->capture($payment->payment_id, (int) $payment->amount_minor);
        self::reconcile($consultation, $payment->payment_id);
    }

    public static function releaseClosed(int $consultation): void
    {
        $payment = self::claim($consultation, false);
        app(XenditClient::class)->release($payment->payment_id);
        self::reconcile($consultation, $payment->payment_id);
    }

    private static function claim(int $consultation, bool $capture): object
    {
        abort_unless(app(XenditClient::class)->enabled(), 503);

        return DB::transaction(function () use ($consultation, $capture): object {
            $visit = DB::table('consultations')->where('id', $consultation)->lockForUpdate()->first();
            $payment = self::query()->whereKey($consultation)->lockForUpdate()->first();
            abort_unless($visit && $payment && $payment->payment_id, 409);
            if ($capture) {
                abort_unless($visit->status === 'completed' && $visit->completed_at && $visit->ready_at
                    && $visit->patient_joined_at && $visit->doctor_joined_at && $payment->state === 'authorized', 409);
                self::updateLedger($consultation, ['state' => 'capture_requested', 'capture_requested_at' => now()]);
            } else {
                abort_unless(in_array($visit->status, ['cancelled', 'interrupted', 'expired'], true)
                    && in_array($payment->state, ['authorized', 'release_pending'], true), 409);
                self::updateLedger($consultation, ['state' => 'release_requested', 'release_requested_at' => now()]);
            }

            return $payment;
        }, attempts: 3);
    }

    private static function assertPayment(object $payment, array $provider, string $id): void
    {
        if ($payment->saved_token_digest) {
            $token = app(XenditClient::class)->identifier($provider['payment_token_id'] ?? null);
            if (! hash_equals($payment->saved_token_digest, hash_hmac('sha256', $token, config('app.key')))) {
                throw new XenditUnavailable;
            }
        }
        if (($provider['payment_id'] ?? null) !== $id || ($payment->payment_id && $payment->payment_id !== $id)
            || ($provider['business_id'] ?? null) !== config('xendit.business_id')
            || ($provider['reference_id'] ?? null) !== $payment->reference
            || ! $payment->payment_request_id || ($provider['payment_request_id'] ?? null) !== $payment->payment_request_id
            || ! $payment->customer_id || ($provider['customer_id'] ?? null) !== $payment->customer_id
            || ($provider['channel_code'] ?? null) !== 'CARDS'
            || ($provider['country'] ?? null) !== 'PH' || ($provider['currency'] ?? null) !== 'PHP'
            || ($provider['capture_method'] ?? null) !== 'MANUAL'
            || self::minor($provider['request_amount'] ?? null) !== (int) $payment->amount_minor) {
            throw new XenditUnavailable;
        }
    }

    private static function minor(mixed $amount): int
    {
        if (! is_numeric($amount) || ! is_finite((float) $amount) || $amount < 0 || $amount > 10000000
            || abs((float) $amount * 100 - round((float) $amount * 100)) > 0.00001) {
            throw new XenditUnavailable;
        }

        return (int) round((float) $amount * 100);
    }

    private static function updateLedger(int $consultation, array $data): void
    {
        self::query()->whereKey($consultation)->update($data + ['updated_at' => now()]);
    }
}

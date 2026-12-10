<?php

namespace App\Services\Payments;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PatientPaymentMethods
{
    public function __construct(private XenditClient $client) {}

    public function preference(User $patient): ?object
    {
        return DB::table('patient_payment_preferences')->where('user_id', $patient->id)->first();
    }

    public function needsOnboarding(User $patient): bool
    {
        return $this->client->enabled() && ! $this->preference($patient)?->onboarding_completed_at;
    }

    public function skip(User $patient): void
    {
        $this->locked($patient, function () use ($patient): void {
            DB::table('patient_payment_preferences')->where('user_id', $patient->id)
                ->update(['onboarding_completed_at' => now(), 'updated_at' => now()]);
        });
    }

    public function start(User $patient): string
    {
        abort_unless($this->client->enabled(), 503);
        $reference = $this->locked($patient, function () use ($patient): string {
            $row = $this->preference($patient);
            if ($row->state === 'pending') {
                abort_unless(is_string($row->encrypted_checkout) && $row->encrypted_checkout !== '', 409);

                return '';
            }
            abort_unless(in_array($row->state, ['not_started', 'expired', 'removed'], true), 409);
            $reference = (string) Str::uuid();
            DB::table('patient_payment_preferences')->where('user_id', $patient->id)->update([
                'state' => 'creating', 'reference' => $reference, 'session_id' => null,
                'customer_id' => null, 'encrypted_checkout' => null, 'encrypted_token' => null,
                'token_digest' => null, 'network' => null, 'last_four' => null,
                'consented_at' => now(), 'updated_at' => now(),
            ]);

            return $reference;
        });
        if ($reference === '') {
            return $this->client->checkoutUrl(Crypt::decryptString($this->preference($patient)->encrypted_checkout));
        }

        // Use account identity only; never include symptoms or medical records.
        $name = Str::limit(trim($patient->name), 100, '');
        $session = $this->client->createSaveSession($reference, [
            'reference_id' => 'sinichi-patient-'.$patient->id,
            'type' => 'INDIVIDUAL',
            'email' => $patient->email,
            'individual_detail' => ['given_names' => $name],
        ]);
        $this->assertSession($session, $reference);
        if (($session['status'] ?? null) !== 'ACTIVE') {
            throw new XenditUnavailable;
        }
        $sessionId = $this->client->identifier($session['payment_session_id'] ?? null);
        $customerId = $this->client->identifier($session['customer_id'] ?? null);
        $url = $this->client->checkoutUrl($session['payment_link_url'] ?? null);
        $updated = DB::table('patient_payment_preferences')->where('user_id', $patient->id)->where('reference', $reference)
            ->where('state', 'creating')->update([
                'state' => 'pending', 'session_id' => $sessionId, 'customer_id' => $customerId,
                'encrypted_checkout' => Crypt::encryptString($url), 'updated_at' => now(),
            ]);
        abort_unless($updated === 1, 409);

        return $url;
    }

    public function recoverCreating(string $reference, string $sessionId): void
    {
        abort_unless($this->client->enabled(), 503);
        $row = DB::table('patient_payment_preferences')->where('reference', $reference)->where('state', 'creating')->first();
        abort_unless($row && $row->consented_at && ! $row->session_id, 409);
        $patient = User::find($row->user_id);
        abort_unless($patient && $patient->role === 'patient' && $patient->email_verified_at, 409);
        $session = $this->client->session($sessionId);
        $this->assertSession($session, $reference);
        if (($session['payment_session_id'] ?? null) !== $sessionId
            || ! in_array($session['status'] ?? null, ['ACTIVE', 'COMPLETED', 'EXPIRED', 'CANCELED'], true)) {
            throw new XenditUnavailable;
        }
        $customerId = $this->client->identifier($session['customer_id'] ?? null);
        $this->client->assertCustomer($customerId, $patient->id);
        $checkout = ($session['status'] === 'ACTIVE')
            ? Crypt::encryptString($this->client->checkoutUrl($session['payment_link_url'] ?? null)) : null;
        $updated = DB::table('patient_payment_preferences')->where('user_id', $patient->id)
            ->where('reference', $reference)->where('state', 'creating')->whereNull('session_id')
            ->update(['state' => 'pending', 'session_id' => $sessionId, 'customer_id' => $customerId,
                'encrypted_checkout' => $checkout, 'updated_at' => now()]);
        abort_unless($updated === 1, 409);
        // The ordinary status check verifies the token/terminal status; never reissue creation.
    }

    public function sync(User $patient): void
    {
        $row = $this->preference($patient);
        if ($row?->state === 'creating') {
            // The provider may have accepted the original request. Do not retry a mutation.
            throw new XenditUnavailable;
        }
        if (! $row || $row->state !== 'pending') {
            return;
        }
        $session = $this->client->session($row->session_id);
        $this->assertSession($session, $row->reference);
        if (($session['payment_session_id'] ?? null) !== $row->session_id || ($session['customer_id'] ?? null) !== $row->customer_id) {
            throw new XenditUnavailable;
        }
        if (in_array($session['status'] ?? null, ['EXPIRED', 'CANCELED'], true)) {
            $this->transition($row, ['state' => 'expired', 'encrypted_checkout' => null]);

            return;
        }
        if (($session['status'] ?? null) !== 'COMPLETED') {
            return;
        }
        $id = $this->client->identifier($session['payment_token_id'] ?? $session['latest_payment_token_id'] ?? null);
        $token = $this->client->token($id);
        if (($token['payment_token_id'] ?? null) !== $id || ($token['business_id'] ?? null) !== config('xendit.business_id')
            || ($token['customer_id'] ?? null) !== $row->customer_id || ($token['channel_code'] ?? null) !== 'CARDS'
            || ($token['country'] ?? null) !== 'PH' || ($token['currency'] ?? null) !== 'PHP') {
            throw new XenditUnavailable;
        }
        if (($token['status'] ?? null) !== 'ACTIVE') {
            return;
        }
        $network = strtoupper((string) data_get($token, 'channel_properties.card_details.network'));
        $masked = (string) data_get($token, 'channel_properties.card_details.masked_card_number');
        $lastFour = preg_match('/\A[0-9*Xx -]*[*Xx][0-9*Xx -]*([0-9]{4})\z/', $masked, $match) ? $match[1] : null;
        $supported = in_array($network, ['VISA', 'MASTERCARD'], true);
        $this->transition($row, [
            'state' => $supported ? 'saved' : 'unsupported',
            'encrypted_token' => Crypt::encryptString($id),
            'token_digest' => hash_hmac('sha256', $id, config('app.key')),
            'network' => $supported ? $network : null,
            'last_four' => $supported ? $lastFour : null,
            'encrypted_checkout' => null,
            'onboarding_completed_at' => $supported ? now() : $row->onboarding_completed_at,
        ]);
    }

    public function remove(User $patient): void
    {
        $row = $this->locked($patient, function () use ($patient): object {
            $row = $this->preference($patient);
            abort_unless(in_array($row->state, ['saved', 'unsupported', 'removing'], true), 409);
            DB::table('patient_payment_preferences')->where('user_id', $patient->id)->update(['state' => 'removing', 'updated_at' => now()]);

            return $row;
        });
        $id = Crypt::decryptString($row->encrypted_token);
        $token = $this->client->token($id);
        if (($token['payment_token_id'] ?? null) !== $id || ($token['business_id'] ?? null) !== config('xendit.business_id')
            || ($token['customer_id'] ?? null) !== $row->customer_id) {
            throw new XenditUnavailable;
        }
        if (! in_array($token['status'] ?? null, ['CANCELED', 'EXPIRED'], true)) {
            $token = $this->client->cancelToken($id);
        }
        if (($token['payment_token_id'] ?? null) !== $id || ! in_array($token['status'] ?? null, ['CANCELED', 'EXPIRED'], true)) {
            throw new XenditUnavailable;
        }
        DB::table('patient_payment_preferences')->where('user_id', $patient->id)->where('reference', $row->reference)->where('state', 'removing')->update([
            'state' => 'removed', 'encrypted_token' => null, 'token_digest' => null,
            'network' => null, 'last_four' => null, 'updated_at' => now(),
        ]);
    }

    private function assertSession(array $session, string $reference): void
    {
        if (($session['business_id'] ?? null) !== config('xendit.business_id') || ($session['reference_id'] ?? null) !== $reference
            || ($session['session_type'] ?? null) !== 'SAVE' || ($session['currency'] ?? null) !== 'PHP'
            || ($session['country'] ?? null) !== 'PH' || ! is_numeric($session['amount'] ?? null) || (float) $session['amount'] !== 0.0) {
            throw new XenditUnavailable;
        }
    }

    private function transition(object $row, array $data): void
    {
        DB::table('patient_payment_preferences')->where('user_id', $row->user_id)->where('reference', $row->reference)
            ->where('state', 'pending')->update($data + ['updated_at' => now()]);
    }

    private function locked(User $patient, callable $callback): mixed
    {
        abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);

        return DB::transaction(function () use ($patient, $callback) {
            User::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            if (! $this->preference($patient)) {
                DB::table('patient_payment_preferences')->insert([
                    'user_id' => $patient->id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            return $callback();
        }, attempts: 3);
    }
}

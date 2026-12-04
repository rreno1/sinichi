<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PatientVerificationCode;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class PatientRegistration
{
    private const TABLE = 'pending_patient_registrations';

    public function start(string $sessionToken, string $email, string $name, string $password): void
    {
        if (! $this->emailSendAllowed($email) || User::where('email', $email)->exists()) {
            return;
        }

        $id = $this->id($sessionToken);
        $code = $this->newCode();
        DB::table(self::TABLE)->insert([
            'id' => $id,
            'email' => $email,
            'name' => $name,
            'password_hash' => Hash::make($password),
            'code_digest' => $this->digest($id, $code),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ]);
        $this->send($email, $code);
    }

    public function resend(string $sessionToken): void
    {
        $id = $this->id($sessionToken);
        $delivery = DB::transaction(function () use ($id): ?array {
            $pending = DB::table(self::TABLE)->where('id', $id)->lockForUpdate()->first();
            if (! $pending || Carbon::parse($pending->expires_at)->lte(now())
                || Carbon::parse($pending->sent_at)->addMinute()->gt(now())
                || ! $this->emailSendAllowed($pending->email)) {
                return null;
            }

            $code = $this->newCode();
            DB::table(self::TABLE)->where('id', $id)->update([
                'code_digest' => $this->digest($id, $code),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(10),
            ]);

            return [$pending->email, $code];
        });

        if ($delivery) {
            $this->send(...$delivery);
        }
    }

    public function verify(string $sessionToken, string $code): bool
    {
        $id = $this->id($sessionToken);

        try {
            return DB::transaction(function () use ($id, $code): bool {
                $pending = DB::table(self::TABLE)->where('id', $id)->lockForUpdate()->first();
                if (! $pending || Carbon::parse($pending->expires_at)->lte(now()) || $pending->attempts >= 5) {
                    return false;
                }
                if (! hash_equals($pending->code_digest, $this->digest($id, $code))) {
                    DB::table(self::TABLE)->where('id', $id)->increment('attempts');

                    return false;
                }

                $patient = new User(['name' => $pending->name, 'email' => $pending->email, 'password' => $pending->password_hash]);
                $patient->role = 'patient';
                $patient->email_verified_at = now();
                $patient->save();
                DB::table(self::TABLE)->where('id', $id)->delete();

                return true;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Another browser already completed registration for this address.
            DB::table(self::TABLE)->where('id', $id)->delete();

            return false;
        }
    }

    private function id(string $sessionToken): string
    {
        return hash('sha256', $sessionToken);
    }

    private function digest(string $id, string $code): string
    {
        return hash_hmac('sha256', "patient-email:$id:$code", config('app.key'));
    }

    private function newCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function emailSendAllowed(string $email): bool
    {
        return RateLimiter::attempt('patient-registration:'.hash('sha256', $email), 5, fn () => true, 3600);
    }

    private function send(string $email, string $code): void
    {
        Notification::route('mail', $email)->notify(new PatientVerificationCode($code));
    }
}

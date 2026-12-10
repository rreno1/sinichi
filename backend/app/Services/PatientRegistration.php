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

    public function start(string $sessionToken, string $email, string $name, string $password, ?string $invitationDigest = null): bool
    {
        if (User::where('email', $email)->exists()) {
            return false;
        }

        if ($invitationDigest !== null && ! $this->activeInvitation($invitationDigest, $email)) {
            return false;
        }
        if (! $this->emailSendAllowed($email)) {
            return false;
        }

        $id = $this->id($sessionToken);
        $code = $this->newCode();
        DB::table(self::TABLE)->insert([
            'id' => $id,
            'doctor_invitation_digest' => $invitationDigest,
            'email' => $email,
            'name' => $name,
            'password_hash' => Hash::make($password),
            'code_digest' => $this->digest($id, $code),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ]);
        $this->send($email, $code);

        return true;
    }

    public function pending(string $sessionToken, bool $doctor = false): bool
    {
        $row = DB::table(self::TABLE)->where('id', $this->id($sessionToken))->first();

        return $row !== null && $doctor === ($row->doctor_invitation_digest !== null)
            && Carbon::parse($row->expires_at)->gt(now())
            && ! User::where('email', $row->email)->exists()
            && (! $doctor || $this->activeInvitation($row->doctor_invitation_digest, $row->email));
    }

    public function resend(string $sessionToken, bool $doctor = false): bool
    {
        $id = $this->id($sessionToken);
        $delivery = DB::transaction(function () use ($id, $doctor): ?array {
            $pending = DB::table(self::TABLE)->where('id', $id)->lockForUpdate()->first();
            if (! $pending || $doctor !== ($pending->doctor_invitation_digest !== null)
                || User::where('email', $pending->email)->exists()
                || ($doctor && ! $this->activeInvitation($pending->doctor_invitation_digest, $pending->email))
                || Carbon::parse($pending->expires_at)->lte(now())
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

        if (! $delivery) {
            return false;
        }
        $this->send(...$delivery);

        return true;
    }

    public function verify(string $sessionToken, string $code, bool $doctor = false): bool
    {
        return $this->verifyUser($sessionToken, $code, $doctor) !== null;
    }

    public function verifyUser(string $sessionToken, string $code, bool $doctor = false): ?User
    {
        $id = $this->id($sessionToken);

        try {
            return DB::transaction(function () use ($id, $code, $doctor): ?User {
                $pending = DB::table(self::TABLE)->where('id', $id)->lockForUpdate()->first();
                if (! $pending || $doctor !== ($pending->doctor_invitation_digest !== null)
                    || Carbon::parse($pending->expires_at)->lte(now()) || $pending->attempts >= 5) {
                    return null;
                }
                if (! hash_equals($pending->code_digest, $this->digest($id, $code))) {
                    DB::table(self::TABLE)->where('id', $id)->increment('attempts');

                    return null;
                }

                if ($doctor && ! $this->activeInvitation($pending->doctor_invitation_digest, $pending->email, true)) {
                    return null;
                }

                $patient = new User(['name' => $pending->name, 'email' => $pending->email, 'password' => $pending->password_hash]);
                $patient->role = $doctor ? 'doctor' : 'patient';
                $patient->email_verified_at = now();
                $patient->save();
                if ($doctor) {
                    DB::table('doctor_applications')->insert([
                        'user_id' => $patient->id,
                        'status' => 'credentials_required',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DB::table('doctor_invitations')->where('digest', $pending->doctor_invitation_digest)
                        ->update(['consumed_at' => now()]);
                }
                DB::table(self::TABLE)->where('id', $id)->delete();

                return $patient;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Another browser already completed registration for this address.
            DB::table(self::TABLE)->where('id', $id)->delete();

            return null;
        }
    }

    public function activeInvitation(string $digest, string $email, bool $lock = false): bool
    {
        $query = DB::table('doctor_invitations')->where('digest', $digest)->where('email', $email)
            ->whereNull('consumed_at')->where('expires_at', '>', now());

        return ($lock ? $query->lockForUpdate() : $query)->first() !== null;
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

<?php

namespace App\Models;

use App\AccountNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

class PendingPatientRegistration extends Model
{
    protected $table = 'pending_patient_registrations';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['id', 'doctor_invitation_digest', 'email', 'name', 'password_hash', 'code_digest', 'sent_at', 'expires_at'];

    protected $hidden = ['id', 'password_hash', 'code_digest', 'doctor_invitation_digest'];

    public static function start(string $sessionToken, string $email, string $name, string $password, ?string $invitationDigest = null): bool
    {
        if (User::where('email', $email)->exists()) {
            return false;
        }

        if ($invitationDigest !== null && ! DoctorInvitation::isActive($invitationDigest, $email)) {
            return false;
        }
        if (! self::emailSendAllowed($email)) {
            return false;
        }

        $id = self::tokenDigest($sessionToken);
        $code = self::newCode();
        self::create([
            'id' => $id,
            'doctor_invitation_digest' => $invitationDigest,
            'email' => $email,
            'name' => $name,
            'password_hash' => Hash::make($password),
            'code_digest' => self::digest($id, $code),
            'sent_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ]);
        self::send($email, $code);

        return true;
    }

    public static function pending(string $sessionToken, bool $doctor = false): bool
    {
        $row = self::query()->whereKey(self::tokenDigest($sessionToken))->first();

        return $row !== null && $doctor === ($row->doctor_invitation_digest !== null)
            && Carbon::parse($row->expires_at)->gt(now())
            && ! User::where('email', $row->email)->exists()
            && (! $doctor || DoctorInvitation::isActive($row->doctor_invitation_digest, $row->email));
    }

    public static function resend(string $sessionToken, bool $doctor = false): bool
    {
        $id = self::tokenDigest($sessionToken);
        $delivery = DB::transaction(function () use ($id, $doctor): ?array {
            $pending = self::query()->whereKey($id)->lockForUpdate()->first();
            if (! $pending || $doctor !== ($pending->doctor_invitation_digest !== null)
                || User::where('email', $pending->email)->exists()
                || ($doctor && ! DoctorInvitation::isActive($pending->doctor_invitation_digest, $pending->email))
                || Carbon::parse($pending->expires_at)->lte(now())
                || Carbon::parse($pending->sent_at)->addMinute()->gt(now())
                || ! self::emailSendAllowed($pending->email)) {
                return null;
            }

            $code = self::newCode();
            self::query()->whereKey($id)->update([
                'code_digest' => self::digest($id, $code),
                'attempts' => 0,
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(10),
            ]);

            return [$pending->email, $code];
        });

        if (! $delivery) {
            return false;
        }
        self::send(...$delivery);

        return true;
    }

    public static function verify(string $sessionToken, string $code, bool $doctor = false): bool
    {
        return self::verifyUser($sessionToken, $code, $doctor) !== null;
    }

    public static function verifyUser(string $sessionToken, string $code, bool $doctor = false): ?User
    {
        $id = self::tokenDigest($sessionToken);

        try {
            return DB::transaction(function () use ($id, $code, $doctor): ?User {
                $pending = self::query()->whereKey($id)->lockForUpdate()->first();
                if (! $pending || $doctor !== ($pending->doctor_invitation_digest !== null)
                    || Carbon::parse($pending->expires_at)->lte(now()) || $pending->attempts >= 5) {
                    return null;
                }
                if (! hash_equals($pending->code_digest, self::digest($id, $code))) {
                    self::query()->whereKey($id)->increment('attempts');

                    return null;
                }

                if ($doctor && ! DoctorInvitation::isActive($pending->doctor_invitation_digest, $pending->email, true)) {
                    return null;
                }

                $patient = new User(['name' => $pending->name, 'email' => $pending->email, 'password' => $pending->password_hash]);
                $patient->role = $doctor ? 'doctor' : 'patient';
                $patient->email_verified_at = now();
                $patient->save();
                if ($doctor) {
                    DoctorApplication::query()->insert([
                        'user_id' => $patient->id,
                        'status' => 'credentials_required',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                    DoctorInvitation::query()->whereKey($pending->doctor_invitation_digest)
                        ->update(['consumed_at' => now()]);
                }
                self::query()->whereKey($id)->delete();

                return $patient;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            // Another browser already completed registration for this address.
            self::query()->whereKey($id)->delete();

            return null;
        }
    }

    private static function tokenDigest(string $sessionToken): string
    {
        return hash('sha256', $sessionToken);
    }

    private static function digest(string $id, string $code): string
    {
        return hash_hmac('sha256', "patient-email:$id:$code", config('app.key'));
    }

    private static function newCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private static function emailSendAllowed(string $email): bool
    {
        return RateLimiter::attempt('patient-registration:'.hash('sha256', $email), 5, fn () => true, 3600);
    }

    private static function send(string $email, string $code): void
    {
        $message = (new MailMessage)
            ->subject('Your agac telecare email verification code')
            ->line("Your verification code is **{$code}**.")
            ->line('It expires in 10 minutes. Enter it in the same browser where you registered.')
            ->line('If you did not start registration, ignore this email. Do not share this code.');
        Notification::route('mail', $email)->notify(new AccountNotification($message));
    }
}

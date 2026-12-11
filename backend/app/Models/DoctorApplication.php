<?php

namespace App\Models;

use App\AccountNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class DoctorApplication extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $hidden = ['professional_profile', 'license_digest'];

    public static function submit(User $doctor, array $profile, array $documents): bool
    {
        try {
            $saved = DB::transaction(function () use ($doctor, $profile, $documents): bool {
                $application = self::query()->whereKey($doctor->id)->lockForUpdate()->first();
                if (! $application || $application->status !== 'credentials_required') {
                    return false;
                }

                foreach ($documents as $kind => $file) {
                    /** @var UploadedFile $file */
                    $contents = file_get_contents($file->getRealPath());
                    if ($contents === false || strlen($contents) > 1024 * 1024) {
                        abort(422);
                    }
                    DoctorCredential::create([
                        'user_id' => $doctor->id,
                        'kind' => $kind,
                        'encrypted_contents' => Crypt::encryptString($contents),
                        'size' => strlen($contents),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                self::query()->whereKey($doctor->id)->update([
                    'professional_profile' => Crypt::encryptString(json_encode($profile, JSON_THROW_ON_ERROR)),
                    'license_digest' => hash_hmac('sha256', 'doctor-license:'.$profile['license_number'], config('app.key')),
                    'license_expires_on' => $profile['license_expires_on'],
                    'status' => 'pending_review',
                    'submitted_at' => now(),
                    'updated_at' => now(),
                ]);

                return true;
            }, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        if ($saved) {
            self::notifyStatus($doctor);
        }

        return $saved;
    }

    public static function decide(User $reviewer, User $doctor, string $decision, array $checks): bool
    {
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        $saved = DB::transaction(function () use ($reviewer, $doctor, $decision, $checks): bool {
            $application = self::query()->whereKey($doctor->id)->lockForUpdate()->first();
            if (! $application || $application->status !== 'pending_review' || $doctor->role !== 'doctor' || ! StaffAccount::allows($reviewer, 'verification')) {
                return false;
            }
            if ($decision === 'approved' && (
                ! $checks['license_checked'] || ! $checks['identity_checked'] || ! $checks['documents_checked']
                || $application->license_expires_on < now()->toDateString()
                || DoctorCredential::query()->where('user_id', $doctor->id)->whereIn('kind', DoctorCredential::REQUIRED)->count() !== count(DoctorCredential::REQUIRED)
            )) {
                return false;
            }
            DB::table('doctor_application_decisions')->insert([
                'user_id' => $doctor->id,
                'reviewer_id' => $reviewer->id,
                'decision' => $decision,
                ...$checks,
                'created_at' => now(),
            ]);
            self::query()->whereKey($doctor->id)->update([
                'status' => $decision,
                'updated_at' => now(),
            ]);

            return true;
        }, attempts: 3);

        if ($saved) {
            self::notifyStatus($doctor);
        }

        return $saved;
    }

    private static function notifyStatus(User $doctor): void
    {
        $message = (new MailMessage)
            ->subject('agac telecare doctor application update')
            ->line('Your doctor application has been updated.')
            ->line('Sign in to your agac telecare doctor account to view your current status.');
        $doctor->notify(new AccountNotification($message));
    }
}

<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\DoctorApplicationUpdated;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class DoctorCredentials
{
    public const DOCUMENTS = [
        'diploma' => 'Doctor of Medicine diploma',
        'prc_card' => 'PRC professional identification card',
        'prc_registration' => 'PRC certificate of registration',
        'government_id' => 'Government-issued ID',
        'cv' => 'Professional curriculum vitae',
        'good_standing' => 'Certificate of good standing (optional for this test)',
        'specialty' => 'Specialty or training certificate (if applicable)',
    ];

    public const REQUIRED = ['diploma', 'prc_card', 'prc_registration', 'government_id', 'cv'];

    public function submit(User $doctor, array $profile, array $documents): bool
    {
        try {
            $saved = DB::transaction(function () use ($doctor, $profile, $documents): bool {
                $application = DB::table('doctor_applications')->where('user_id', $doctor->id)->lockForUpdate()->first();
                if (! $application || $application->status !== 'credentials_required') {
                    return false;
                }

                foreach ($documents as $kind => $file) {
                    /** @var UploadedFile $file */
                    $contents = file_get_contents($file->getRealPath());
                    if ($contents === false || strlen($contents) > 1024 * 1024) {
                        abort(422);
                    }
                    DB::table('doctor_credentials')->insert([
                        'user_id' => $doctor->id,
                        'kind' => $kind,
                        'encrypted_contents' => Crypt::encryptString($contents),
                        'size' => strlen($contents),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('doctor_applications')->where('user_id', $doctor->id)->update([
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
            $doctor->notify(new DoctorApplicationUpdated);
        }

        return $saved;
    }

    public function decide(User $reviewer, User $doctor, string $decision, array $checks): bool
    {
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        $saved = DB::transaction(function () use ($reviewer, $doctor, $decision, $checks): bool {
            $application = DB::table('doctor_applications')->where('user_id', $doctor->id)->lockForUpdate()->first();
            if (! $application || $application->status !== 'pending_review' || $doctor->role !== 'doctor' || ! app(OperationsAccess::class)->allows($reviewer, 'verification')) {
                return false;
            }
            if ($decision === 'approved' && (
                ! $checks['license_checked'] || ! $checks['identity_checked'] || ! $checks['documents_checked']
                || $application->license_expires_on < now()->toDateString()
                || DB::table('doctor_credentials')->where('user_id', $doctor->id)->whereIn('kind', self::REQUIRED)->count() !== count(self::REQUIRED)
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
            DB::table('doctor_applications')->where('user_id', $doctor->id)->update([
                'status' => $decision,
                'updated_at' => now(),
            ]);

            return true;
        }, attempts: 3);

        if ($saved) {
            $doctor->notify(new DoctorApplicationUpdated);
        }

        return $saved;
    }
}

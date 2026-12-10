<?php

use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use App\Services\DoctorInvitations;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\PatientPaymentMethods;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

Schedule::call(fn () => DB::table('pending_patient_registrations')->where('expires_at', '<=', now())->delete())
    ->name('remove-expired-patient-registrations')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

Artisan::command('doctor:invite {email}', function (): int {
    if (config('pilot.synthetic_only')) {
        $this->error('Doctor invitations are disabled in the synthetic pilot.');

        return 1;
    }

    $email = Str::lower(trim((string) $this->argument('email')));
    $validator = Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:254']]);
    if ($validator->fails() || ! ($token = app(DoctorInvitations::class)->issue($email))) {
        $this->error('Use a valid email address without an existing account.');

        return 1;
    }
    $this->info(rtrim(config('app.url'), '/').'/doctor/register');
    $this->line('Invitation code (share privately; expires in 24 hours):');
    $this->line($token);

    return 0;
})->purpose('Create a single-use, email-bound doctor registration invitation');

Schedule::call(function (): void {
    $workflow = app(ConsultationWorkflow::class);
    if ($workflow->enabled()) {
        $workflow->expire();
    }
})->name('expire-consultation-rehearsals')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => app(ConsultationVideo::class)->purge())
    ->name('purge-consultation-signaling')->everyMinute()->withoutOverlapping();

Schedule::call(fn () => app(PaidConsultations::class)->sweep())
    ->name('reconcile-paid-rehearsals')->everyMinute()->withoutOverlapping();

Artisan::command('payments:recover {kind} {reference} {provider_id}', function (): int {
    // Operator-only, sandbox-only; no raw gateway payload, personal data or secrets printed.
    $kind = $this->argument('kind');
    $reference = $this->argument('reference');
    $providerId = $this->argument('provider_id');
    if (! app()->environment('local', 'testing') || ! in_array($kind, ['card', 'consultation'], true)
        || ! is_string($reference) || ! Str::isUuid($reference) || ! is_string($providerId)) {
        $this->error('Recovery requires a sandbox and a valid reference and provider ID.');

        return 1;
    }
    try {
        $service = $kind === 'card' ? app(PatientPaymentMethods::class) : app(PaidConsultations::class);
        $service->recoverCreating($reference, $providerId);
    } catch (XenditUnavailable|HttpException) {
        $this->error('Recovery not verified. Keep the original request blocked; do not retry creation.');

        return 1;
    }
    $this->info('Verified provider ID attached. Use the normal status check or scheduler to reconcile.');

    return 0;
})->purpose('Attach a verified existing sandbox provider operation without recreating it');

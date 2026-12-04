<?php

use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use App\Services\DoctorInvitations;
use App\Services\Payments\PaidConsultations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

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

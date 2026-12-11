<?php

use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use App\Models\DoctorInvitation;
use App\Models\PendingPatientRegistration;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\PatientPaymentMethods;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Http\Middleware\AccountResponseHeaders;
use App\Http\Middleware\RequireApprovedPilotAccount;
use App\Http\Middleware\RestrictOwnerAcceptance;
use App\Http\Middleware\RestrictVideoSandbox;
use App\Services\RehearsalEnvironment;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->call(fn () => PendingPatientRegistration::query()->where('expires_at', '<=', now())->delete())
            ->name('remove-expired-patient-registrations')
            ->everyFifteenMinutes()
            ->withoutOverlapping();

        $schedule->call(function (): void {
            $workflow = app(ConsultationWorkflow::class);
            if ($workflow->enabled()) {
                $workflow->expire();
            }
        })->name('expire-consultation-rehearsals')->everyMinute()->withoutOverlapping();

        $schedule->call(fn () => app(ConsultationVideo::class)->purge())
            ->name('purge-consultation-signaling')->everyMinute()->withoutOverlapping();

        $schedule->call(fn () => app(PaidConsultations::class)->sweep())
            ->name('reconcile-paid-rehearsals')->everyMinute()->withoutOverlapping();
    })
    ->booted(function (Application $app): void {
        if (! $app->runningInConsole()) {
            return;
        }

        Artisan::command('doctor:invite {email}', function (): int {
            if (config('pilot.synthetic_only')) {
                $this->error('Doctor invitations are disabled in the synthetic pilot.');

                return 1;
            }

            $email = Str::lower(trim((string) $this->argument('email')));
            $validator = Validator::make(['email' => $email], ['email' => ['required', 'email:rfc', 'max:254']]);
            if ($validator->fails() || ! ($token = DoctorInvitation::issue($email))) {
                $this->error('Use a valid email address without an existing account.');

                return 1;
            }
            $this->info(rtrim(config('app.url'), '/').'/doctor/register');
            $this->line('Invitation code (share privately; expires in 24 hours):');
            $this->line($token);

            return 0;
        })->purpose('Create a single-use, email-bound doctor registration invitation');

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
            } catch (XenditUnavailable|\Symfony\Component\HttpKernel\Exception\HttpException) {
                $this->error('Recovery not verified. Keep the original request blocked; do not retry creation.');

                return 1;
            }
            $this->info('Verified provider ID attached. Use the normal status check or scheduler to reconcile.');

            return 0;
        })->purpose('Attach a verified existing sandbox provider operation without recreating it');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RestrictVideoSandbox::class);
        $middleware->prepend(RestrictOwnerAcceptance::class);
        $middleware->trimStrings(except: ['sdp']);
        $middleware->validateCsrfTokens(except: ['webhooks/xendit']);
        $middleware->web(append: [RequireApprovedPilotAccount::class], prepend: [AccountResponseHeaders::class]);
        $middleware->appendToPriorityList(StartSession::class, RequireApprovedPilotAccount::class);
        $middleware->redirectUsersTo(fn (Request $request) => match ($request->user()?->role) {
            'doctor' => '/doctor/dashboard',
            'admin' => '/admin/doctors',
            'staff' => '/staff/dashboard',
            default => RehearsalEnvironment::videoStagingRequested() ? '/dashboard' : '/onboarding',
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, \Throwable $exception) => $request->is('api/v1/*') || $request->expectsJson());
        $conflict = static function (string $route): string {
            return match ($route) {
                'consultations.request' => 'Check for an active consultation or updated request details before starting another.',
                'consultations.respond' => 'The offer may have expired or been handled already. Check your current offers.',
                'consultations.notes' => 'The draft may have changed in another tab. Check the latest saved version before editing.',
                'consultations.ready' => 'Check that your assessment and plan are saved and that the consultation is still in progress.',
                'consultations.clinical-document.store' => 'The consultation or document changed. Check the latest version before saving again.',
                'consultations.join', 'consultations.leave', 'consultations.complete' => 'The consultation status changed. Open your consultations to see what you can do now.',
                'doctor.orientation.store' => 'Check your doctor dashboard. You may have already completed orientation.',
                'admin.staff.update' => 'Refresh the staff record and confirm the member has verified their email.',
                'admin.settlements.review' => 'Check the latest settlement record before submitting another review.',
                default => 'Open the latest version of the page and check its status before trying again.',
            };
        };

        $invalid = static function (string $route): string {
            return match ($route) {
                'onboarding.save' => 'Reopen your profile setup and continue from the current step.',
                'doctor.credentials.store' => 'Check the required documents and the file types listed on the upload form.',
                'admin.staff.invite', 'admin.staff.update' => 'Choose at least one permission for a staff member you’re inviting or enabling.',
                'admin.doctors.decide' => 'Choose an available decision and complete the required fields.',
                'admin.settlements.review' => 'Check the reference and required fields on the settlement form.',
                'consultations.clinical-document.store' => 'Check the document type and required fields. For a correction, select a valid prior draft and include a reason.',
                default => 'Return to the form, check the required fields, and confirm that the action is still available.',
            };
        };

        $exceptions->render(static function (HttpExceptionInterface $error, Request $request) use ($conflict, $invalid): ?\Illuminate\Http\Response {
            $status = $error->getStatusCode();
            if ($request->expectsJson() || $request->isMethodSafe()
                || $request->routeIs('webhooks.*') || ! in_array($status, [403, 409, 419, 422, 429, 503], true)) {
                return null;
            }

            $route = (string) $request->route()?->getName();
            [$title, $help] = match ($status) {
                403 => ['You can’t perform this action', 'Check that you’re using the right account. If you need access, contact the administrator.'],
                409 => ['This action is no longer available', $conflict($route)],
                419 => ['Your form expired', 'Return to the form and reload it before trying again. If you’re signed out, sign in first.'],
                422 => ['Check the form and try again', $invalid($route)],
                429 => ['Too many attempts', 'Wait a little before trying again. Repeated submissions won’t make the action finish faster.'],
                503 => ['This action is temporarily unavailable', 'Check its current status before trying again. Contact support if the issue continues.'],
            };

            [$destination, $label] = match (true) {
                str_starts_with($route, 'consultations.') => ['/consultations', 'Open consultations'],
                str_starts_with($route, 'onboarding.'), str_starts_with($route, 'profile.') => ['/onboarding', 'Open your profile setup'],
                str_starts_with($route, 'doctor.credentials'), str_starts_with($route, 'doctor.orientation') => ['/doctor/dashboard', 'Open doctor dashboard'],
                str_starts_with($route, 'admin.staff.') => ['/admin/staff', 'Open staff management'],
                str_starts_with($route, 'admin.doctors.'), str_starts_with($route, 'admin.doctor-invitations.') => ['/admin/doctors', 'Open doctor management'],
                str_starts_with($route, 'admin.settlements.') => ['/admin/settlements', 'Open settlements'],
                str_starts_with($route, 'payment-methods.') => ['/dashboard', 'Open patient dashboard'],
                default => ['/login', 'Open sign-in'],
            };

            return response()->view('sinichi::errors.action', compact('title', 'help', 'destination', 'label'), $status, $error->getHeaders())
                ->header('Cache-Control', 'private, no-store')
                ->header('Referrer-Policy', 'no-referrer')
                ->header('X-Content-Type-Options', 'nosniff')
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'");
        });
        $exceptions->dontFlash(['code', 'token', 'invitation_token', 'client', 'sdp', 'fields', 'reason', 'setup_code']);
    })
    ->create();

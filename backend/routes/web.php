<?php

use App\Http\Controllers\Admin\DoctorInvitationController;
use App\Http\Controllers\Admin\DoctorReviewController;
use App\Http\Controllers\Admin\SettlementController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Auth\DoctorRegistrationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Consultation\ClinicalDocumentController;
use App\Http\Controllers\Consultation\PaymentController;
use App\Http\Controllers\Consultation\VideoController;
use App\Http\Controllers\Consultation\WorkflowController;
use App\Http\Controllers\Doctor\CredentialsController;
use App\Http\Controllers\Doctor\DashboardController;
use App\Http\Controllers\Doctor\OnboardingController;
use App\Http\Controllers\Patient\MedicalProfileController;
use App\Http\Controllers\Patient\PaymentMethodController;
use App\Http\Controllers\Payments\XenditWebhookController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;
use App\Http\Controllers\Staff\SetupController;
use App\Http\Middleware\RequireConsultationRehearsal;
use App\Http\Middleware\RequireDoctorReviewEnvironment;
use App\Http\Middleware\RequireOperationsPermission;
use App\Http\Middleware\RequireVerifiedAdmin;
use App\Http\Middleware\RequireVerifiedDoctor;
use App\Http\Middleware\RequireVerifiedPatient;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Only managed releases have a server-generated marker; expose no configuration or records.
Route::get('/release-health', function () {
    $marker = base_path('../.release-sha');
    abort_unless(is_file($marker), 404);
    $release = trim((string) file_get_contents($marker));
    abort_unless(preg_match('/\\A[0-9a-f]{40}\\z/', $release) === 1, 503);

    return response($release, 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store, private']);
})->middleware('throttle:30,1');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'sinichi::auth.login')->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:account-login');
    if (! config('pilot.synthetic_only')) {
        Route::view('/register', 'sinichi::auth.register')->name('register');
        Route::post('/register', [RegistrationController::class, 'store'])->middleware('throttle:8,10,register:')->block(15, 5);
        Route::get('/verify-email', [RegistrationController::class, 'show'])->name('verify.show');
        Route::post('/verify-email', [RegistrationController::class, 'confirm'])->name('verify.confirm')->middleware('throttle:20,10,verify:')->block();
        Route::post('/verify-email/resend', [RegistrationController::class, 'resend'])->name('verify.resend')->middleware('throttle:10,10,resend:')->block(15, 5);
        Route::view('/forgot-password', 'sinichi::auth.forgot')->name('password.request');
        Route::post('/forgot-password', [PasswordController::class, 'send'])->name('password.email')->middleware('throttle:account-recovery');
        Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->name('password.reset');
        Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update')->middleware('throttle:12,10,reset:');
    }
});

Route::middleware(['auth', 'auth.session'])->group(function (): void {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
    Route::middleware(RequireVerifiedPatient::class)->group(function (): void {
        Route::get('/onboarding', [MedicalProfileController::class, 'show'])->name('onboarding');
        Route::get('/onboarding/{step}', [MedicalProfileController::class, 'show'])->where('step', '[1-3]')->name('onboarding.step');
        Route::post('/onboarding/{step}', [MedicalProfileController::class, 'save'])->where('step', '[1-3]')->name('onboarding.save');
        Route::get('/dashboard', [MedicalProfileController::class, 'dashboard'])->name('dashboard');
        Route::view('/premium', 'sinichi::patients.premium')->name('premium');
        Route::get('/profile', [MedicalProfileController::class, 'profile'])->name('profile');
        Route::post('/profile/edit', [MedicalProfileController::class, 'edit'])->name('profile.edit');
        if (! config('pilot.synthetic_only')) {
            Route::get('/payment-methods', [PaymentMethodController::class, 'show'])->name('payment-methods');
            Route::post('/payment-methods/start', [PaymentMethodController::class, 'start'])->middleware('throttle:5,10')->name('payment-methods.start');
            Route::post('/payment-methods/refresh', [PaymentMethodController::class, 'refresh'])->middleware('throttle:15,1')->name('payment-methods.refresh');
            Route::post('/payment-methods/skip', [PaymentMethodController::class, 'skip'])->name('payment-methods.skip');
            Route::post('/payment-methods/remove', [PaymentMethodController::class, 'remove'])->middleware('throttle:5,10')->name('payment-methods.remove');
        }
    });
});

Route::prefix('doctor')->name('doctor.')->group(function (): void {
    if (! config('pilot.synthetic_only')) {
        Route::middleware('guest')->group(function (): void {
            Route::view('/login', 'sinichi::auth.login', ['doctor' => true])->name('login');
            Route::post('/login', [SessionController::class, 'doctor'])->middleware('throttle:account-login');
            Route::view('/forgot-password', 'sinichi::auth.forgot', ['accountRole' => 'doctor'])->name('password.request');
            Route::post('/forgot-password', [PasswordController::class, 'send'])->defaults('accountRole', 'doctor')->name('password.email')->middleware('throttle:account-recovery');
            Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->defaults('accountRole', 'doctor')->name('password.reset');
            Route::post('/reset-password', [PasswordController::class, 'reset'])->defaults('accountRole', 'doctor')->name('password.update')->middleware('throttle:12,10,reset:');
            Route::view('/register', 'sinichi::auth.register', ['doctor' => true])->name('register');
            Route::post('/register', [DoctorRegistrationController::class, 'store'])->middleware('throttle:8,10,doctor-register:')->block(15, 5);
            Route::get('/verify-email', [DoctorRegistrationController::class, 'show'])->name('verify.show');
            Route::post('/verify-email', [DoctorRegistrationController::class, 'confirm'])->name('verify.confirm')->middleware('throttle:20,10,doctor-verify:')->block();
            Route::post('/verify-email/resend', [DoctorRegistrationController::class, 'resend'])->name('verify.resend')->middleware('throttle:10,10,doctor-resend:')->block(15, 5);
        });

        Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'auth.session'])->name('dashboard');
    }
});

if (! config('pilot.synthetic_only')) {
    Route::middleware(RequireDoctorReviewEnvironment::class)->group(function (): void {
        Route::middleware(['auth', 'auth.session', RequireVerifiedDoctor::class])->prefix('doctor')->name('doctor.')->group(function (): void {
            Route::get('/credentials', [CredentialsController::class, 'show'])->name('credentials');
            Route::post('/credentials', [CredentialsController::class, 'store'])->middleware('throttle:5,10,credentials:')->name('credentials.store');
            Route::get('/orientation', [OnboardingController::class, 'show'])->name('orientation');
            Route::post('/orientation', [OnboardingController::class, 'store'])->name('orientation.store');
        });

        Route::prefix('staff')->name('staff.')->group(function (): void {
            Route::middleware('guest')->group(function (): void {
                Route::view('/login', 'sinichi::admin.login', ['staffLogin' => true])->name('login');
                Route::post('/login', [SessionController::class, 'staff'])->middleware('throttle:account-login');
                Route::view('/forgot-password', 'sinichi::auth.forgot', ['accountRole' => 'staff'])->name('password.request');
                Route::post('/forgot-password', [PasswordController::class, 'send'])->defaults('accountRole', 'staff')->name('password.email')->middleware('throttle:account-recovery');
                Route::get('/reset-password/{token}', [PasswordController::class, 'edit'])->defaults('accountRole', 'staff')->name('password.reset');
                Route::post('/reset-password', [PasswordController::class, 'reset'])->defaults('accountRole', 'staff')->name('password.update')->middleware('throttle:12,10,reset:');
                Route::view('/setup', 'sinichi::staff.setup')->name('setup');
                Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:8,10,staff-setup:')->block();
            });
            Route::get('/dashboard', StaffDashboardController::class)
                ->middleware(['auth', 'auth.session', RequireOperationsPermission::class.':workspace'])->name('dashboard');
        });

        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::middleware('guest')->group(function (): void {
                Route::view('/login', 'sinichi::admin.login')->name('login');
                Route::post('/login', [SessionController::class, 'admin'])->middleware('throttle:account-login');
            });
            Route::middleware(['auth', 'auth.session', RequireVerifiedAdmin::class])->group(function (): void {
                Route::get('/staff', [StaffController::class, 'index'])->name('staff');
                Route::post('/staff', [StaffController::class, 'invite'])->middleware('throttle:5,10,staff-invite:')->name('staff.invite');
                Route::post('/staff/{staff}', [StaffController::class, 'update'])->whereNumber('staff')->middleware('throttle:10,1,staff-update:')->name('staff.update');
            });
            Route::middleware(['auth', 'auth.session', RequireOperationsPermission::class.':billing'])->group(function (): void {
                Route::get('/settlements', [SettlementController::class, 'index'])->name('settlements');
                Route::post('/settlements/{consultation}', [SettlementController::class, 'review'])->whereNumber('consultation')->middleware('throttle:5,1,settlement-review:')->name('settlements.review');
            });
            Route::middleware(['auth', 'auth.session', RequireOperationsPermission::class.':verification'])->group(function (): void {
                Route::get('/doctors', [DoctorReviewController::class, 'index'])->name('doctors');
                Route::post('/doctor-invitations', [DoctorInvitationController::class, 'store'])->middleware('throttle:5,10')->name('doctor-invitations.store');
                Route::get('/doctors/{doctor}', [DoctorReviewController::class, 'show'])->whereNumber('doctor')->name('doctors.show');
                Route::get('/doctors/{doctor}/evidence/{credential}', [DoctorReviewController::class, 'evidence'])->whereNumber(['doctor', 'credential'])->middleware('throttle:30,1')->name('doctors.evidence');
                Route::post('/doctors/{doctor}/decision', [DoctorReviewController::class, 'decide'])->whereNumber('doctor')->middleware('throttle:5,1')->name('doctors.decide');
            });
        });
    });
}

Route::prefix('consultations')->name('consultations.')->middleware([RequireConsultationRehearsal::class, 'auth', 'auth.session'])->group(function (): void {
    Route::get('/', [WorkflowController::class, 'index'])->name('index');
    Route::middleware(RequireVerifiedPatient::class)->group(function (): void {
        Route::post('/', [WorkflowController::class, 'request'])->middleware('throttle:5,10')->name('request');
        Route::post('/{consultation}/payment', [PaymentController::class, 'start'])->whereNumber('consultation')->middleware('throttle:5,10,paid-start:')->name('payment.start');
        Route::post('/{consultation}/payment/status', [PaymentController::class, 'refresh'])->whereNumber('consultation')->middleware('throttle:10,1,paid-check:')->name('payment.refresh');
        Route::post('/{consultation}/complete', [WorkflowController::class, 'complete'])->whereNumber('consultation')->name('complete');
    });
    Route::middleware(RequireVerifiedDoctor::class)->group(function (): void {
        Route::post('/availability', [WorkflowController::class, 'availability'])->name('availability');
        Route::post('/heartbeat', [WorkflowController::class, 'heartbeat'])->middleware('throttle:30,1')->name('heartbeat');
        Route::post('/{consultation}/respond', [WorkflowController::class, 'respond'])->whereNumber('consultation')->name('respond');
        Route::post('/{consultation}/notes', [WorkflowController::class, 'notes'])->whereNumber('consultation')->name('notes');
        Route::post('/{consultation}/clinical-documents', [ClinicalDocumentController::class, 'store'])->whereNumber('consultation')->middleware('throttle:10,1,clinical-document:')->name('clinical-document.store');
        Route::post('/{consultation}/ready', [WorkflowController::class, 'ready'])->whereNumber('consultation')->name('ready');
    });
    Route::prefix('/{consultation}/video')->where(['consultation' => '[0-9]+'])->name('video.')->group(function (): void {
        Route::post('/connect', [VideoController::class, 'connect'])->middleware('throttle:10,1,video-connect:')->name('connect');
        Route::post('/poll', [VideoController::class, 'poll'])->middleware('throttle:45,1,video-poll:')->name('poll');
        Route::post('/signal', [VideoController::class, 'signal'])->middleware('throttle:20,1,video-signal:')->name('signal');
        Route::post('/disconnect', [VideoController::class, 'disconnect'])->middleware('throttle:10,1,video-disconnect:')->name('disconnect');
    });
    Route::get('/{consultation}', [WorkflowController::class, 'show'])->whereNumber('consultation')->name('show');
    Route::get('/{consultation}/status', [WorkflowController::class, 'status'])->whereNumber('consultation')->middleware('throttle:30,1')->name('status');
    Route::post('/{consultation}/join', [WorkflowController::class, 'join'])->whereNumber('consultation')->name('join');
    Route::post('/{consultation}/leave', [WorkflowController::class, 'leave'])->whereNumber('consultation')->name('leave');
    Route::get('/{consultation}/documents/{document}', [WorkflowController::class, 'viewDocument'])->whereNumber(['consultation', 'document'])->name('document.show');
    Route::get('/{consultation}/documents/{document}/pdf', [ClinicalDocumentController::class, 'pdf'])->whereNumber(['consultation', 'document'])->middleware('throttle:15,1,clinical-pdf:')->name('document.pdf');
});

Route::post('/webhooks/xendit', XenditWebhookController::class)->name('webhooks.xendit');

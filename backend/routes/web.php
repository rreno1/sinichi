<?php

use App\Http\Controllers\Auth\DoctorRegistrationController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Doctor\DashboardController;
use App\Http\Controllers\Patient\MedicalProfileController;
use App\Http\Middleware\RequireVerifiedPatient;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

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
        Route::get('/profile', [MedicalProfileController::class, 'profile'])->name('profile');
        Route::post('/profile/edit', [MedicalProfileController::class, 'edit'])->name('profile.edit');
    });
});

Route::prefix('doctor')->name('doctor.')->group(function (): void {
    if (! config('pilot.synthetic_only')) {
        Route::middleware('guest')->group(function (): void {
            Route::view('/login', 'sinichi::auth.login', ['doctor' => true])->name('login');
            Route::post('/login', [SessionController::class, 'doctor'])->middleware('throttle:account-login');
            Route::view('/register', 'sinichi::auth.register', ['doctor' => true])->name('register');
            Route::post('/register', [DoctorRegistrationController::class, 'store'])->middleware('throttle:8,10,doctor-register:')->block(15, 5);
            Route::get('/verify-email', [DoctorRegistrationController::class, 'show'])->name('verify.show');
            Route::post('/verify-email', [DoctorRegistrationController::class, 'confirm'])->name('verify.confirm')->middleware('throttle:20,10,doctor-verify:')->block();
            Route::post('/verify-email/resend', [DoctorRegistrationController::class, 'resend'])->name('verify.resend')->middleware('throttle:10,10,doctor-resend:')->block(15, 5);
        });

        Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'auth.session'])->name('dashboard');
    }
});

<?php

use App\Http\Controllers\Auth\{AuthController,StaffOnboardingController,PasswordController};
use App\Http\Controllers\Auth\AccountSecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:5,1,guest-auth')->group(function(){
    Route::post('/register',[AuthController::class,'register']);
    Route::post('/login',[AuthController::class,'login']);
    Route::post('/activate',[AuthController::class,'activate']);
    Route::post('/forgot-password',[PasswordController::class,'forgot']);
    Route::post('/reset-password',[PasswordController::class,'reset']);
});
Route::middleware(['auth:sanctum','browser.session','throttle:90,1,authenticated'])->group(function(){
    Route::post('/logout',[AuthController::class,'logout']);
    Route::middleware('active')->group(function(){
        Route::get('/me',[AuthController::class,'me']);
        Route::get('/security/status',[AccountSecurityController::class,'status']);
        Route::post('/security/email/send',[AccountSecurityController::class,'resend'])->middleware('throttle:2,5,email-send');
        Route::post('/security/email/verify',[AccountSecurityController::class,'verify'])->middleware('throttle:5,15,email-verify');
        Route::post('/security/mfa/enroll',[AccountSecurityController::class,'enroll'])->middleware('throttle:3,10,mfa-enroll');
        Route::post('/security/mfa/challenge',[AccountSecurityController::class,'challenge'])->middleware('throttle:5,5,mfa-challenge');
        Route::middleware(\App\Http\Middleware\EnsureAccountVerified::class)->group(function(){
        Route::put('/password',[PasswordController::class,'change'])->middleware('throttle:5,1,password-change');
        Route::post('/staff/onboarding',[StaffOnboardingController::class,'store'])->middleware('role:csr,doctor,admin');
            require __DIR__.'/api/patient.php';
            require __DIR__.'/api/video.php';
            require __DIR__.'/api/csr.php';
            require __DIR__.'/api/doctor.php';
            require __DIR__.'/api/admin.php';
        });
    });
});

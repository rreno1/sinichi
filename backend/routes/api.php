<?php
use App\Http\Controllers\Auth\{AuthController,StaffOnboardingController,PasswordController};
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Patient\{PatientController,CoverageController,EncounterController};
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Admin\IdentityReviewController;
use App\Http\Controllers\Patient\IdentityController;
use App\Http\Controllers\Doctor\AvailabilityController;
use App\Http\Controllers\CSR\CsrController;

use Illuminate\Support\Facades\Route;

Route::middleware('throttle:5,1')->group(function(){
    Route::post('/register',[AuthController::class,'register']);
    Route::post('/login',[AuthController::class,'login']);
    Route::post('/activate',[AuthController::class,'activate']);
    Route::post('/forgot-password',[PasswordController::class,'forgot']);
    Route::post('/reset-password',[PasswordController::class,'reset']);
});
Route::middleware(['auth:sanctum','throttle:60,1'])->group(function(){
    Route::post('/logout',[AuthController::class,'logout']);
    Route::middleware('active')->group(function(){
        Route::get('/me',[AuthController::class,'me']);
        Route::put('/password',[PasswordController::class,'change'])->middleware('throttle:5,1');
        Route::post('/staff/onboarding',[StaffOnboardingController::class,'store'])->middleware('role:csr,doctor,admin');
        Route::middleware('role:patient')->group(function(){
            Route::get('/profile',[PatientController::class,'profile']);
            Route::put('/profile',[PatientController::class,'onboard']);
            Route::middleware('onboarded')->group(function(){
                Route::post('/coverage',[CoverageController::class,'store']);
                Route::put('/coverage/{id}',[CoverageController::class,'update'])->whereNumber('id');
                Route::get('/identity',[IdentityController::class,'show'])->middleware('identity.prototype');
                Route::post('/identity',[IdentityController::class,'store'])->middleware(['identity.prototype','throttle:3,1,identity-submit']);
                Route::get('/capacity',[EncounterController::class,'capacity'])->middleware('identity.verified');
                Route::get('/encounters',[EncounterController::class,'encounters']);
                Route::post('/encounters/{id}/cancel',[EncounterController::class,'cancel'])->whereNumber('id');
                Route::post('/encounters',[EncounterController::class,'requestCare'])->middleware('identity.verified');
            });
        });
        Route::get('/csr/queue',[CsrController::class,'csrQueue'])->middleware(['role:csr','onboarded']);
        Route::prefix('doctor')->middleware(['role:doctor','onboarded'])->group(function(){
            Route::get('/availability',[AvailabilityController::class,'status']);
            Route::put('/availability',[AvailabilityController::class,'update']);
            Route::post('/offers/{id}',[AvailabilityController::class,'respond'])->whereNumber('id');
        });
        Route::prefix('admin')->middleware(['role:admin','onboarded'])->group(function(){
            Route::prefix('identity')->middleware('identity.prototype')->group(function(){
                Route::post('/confirm',[IdentityReviewController::class,'confirm'])->middleware('throttle:5,1,identity-confirm');
                Route::post('/lock',[IdentityReviewController::class,'lock']);
                Route::middleware('identity.review')->group(function(){
                    Route::get('/',[IdentityReviewController::class,'index']);
                    Route::get('/{id}',[IdentityReviewController::class,'show'])->whereNumber('id');
                    Route::get('/{id}/image/{kind}',[IdentityReviewController::class,'image'])->whereNumber('id')->whereIn('kind',['card','selfie']);
                    Route::post('/{id}/decision',[IdentityReviewController::class,'decide'])->whereNumber('id')->middleware('throttle:10,1,identity-decision');
                });
            });
            Route::get('/doctor-shifts',[DoctorScheduleController::class,'index']);
            Route::post('/doctor-shifts',[DoctorScheduleController::class,'store']);
            Route::post('/doctors/{id}/verify',[DoctorScheduleController::class,'verify'])->whereNumber('id');
            Route::get('/staff',[StaffController::class,'index']);
            Route::post('/staff',[StaffController::class,'store'])->middleware('throttle:10,1');
            Route::post('/staff/{id}/invitation',[StaffController::class,'reissue'])->whereNumber('id')->middleware('throttle:10,1');
            Route::patch('/staff/{id}/status',[StaffController::class,'status'])->whereNumber('id');
        });
    });
});

<?php
use App\Http\Controllers\Auth\{AuthController,StaffOnboardingController,PasswordController};
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Patient\{PatientController,CoverageController,DependentController,EncounterController};
use App\Http\Controllers\CSR\CsrController;
use App\Http\Controllers\Billing\BillingController;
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
        Route::post('/staff/onboarding',[StaffOnboardingController::class,'store'])->middleware('role:csr,doctor,billing,admin');
        Route::middleware('role:patient')->group(function(){
            Route::get('/profile',[PatientController::class,'profile']);
            Route::put('/profile',[PatientController::class,'onboard']);
            Route::middleware('onboarded')->group(function(){
                Route::post('/coverage',[CoverageController::class,'store']);
                Route::put('/coverage/{id}',[CoverageController::class,'update'])->whereNumber('id');
                Route::post('/dependents',[DependentController::class,'store']);
                Route::put('/dependents/{id}',[DependentController::class,'update'])->whereNumber('id');
                Route::get('/encounters',[EncounterController::class,'encounters']);
                Route::post('/encounters',[EncounterController::class,'requestCare']);
            });
        });
        Route::prefix('csr')->middleware(['role:csr','onboarded'])->group(function(){
            Route::get('/queue',[CsrController::class,'csrQueue']);
            Route::post('/queue/{id}/claim',[CsrController::class,'claim'])->whereNumber('id');
            Route::get('/queue/{id}',[CsrController::class,'show'])->whereNumber('id');
        });
        Route::get('/billing/queue',[BillingController::class,'billingQueue'])->middleware(['role:billing','onboarded']);
        Route::prefix('admin')->middleware(['role:admin','onboarded'])->group(function(){
            Route::get('/staff',[StaffController::class,'index']);
            Route::post('/staff',[StaffController::class,'store'])->middleware('throttle:10,1');
            Route::post('/staff/{id}/invitation',[StaffController::class,'reissue'])->whereNumber('id')->middleware('throttle:10,1');
            Route::patch('/staff/{id}/status',[StaffController::class,'status'])->whereNumber('id');
        });
    });
});

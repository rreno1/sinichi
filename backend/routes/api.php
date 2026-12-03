<?php
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Patient\PatientController;
use App\Http\Controllers\Patient\EncounterController;
use App\Http\Controllers\CSR\CsrController;
use App\Http\Controllers\Billing\BillingController;
use Illuminate\Support\Facades\Route;

// Session creation requires the browser's stateful Sanctum request and CSRF cookie.
Route::middleware(['throttle:5,1'])->group(function () {
    Route::post('/register',[AuthController::class,'register']);
    Route::post('/login',[AuthController::class,'login']);
});
Route::middleware(['auth:sanctum','throttle:60,1'])->group(function () {
    Route::get('/me',[AuthController::class,'me']);
    Route::post('/logout',[AuthController::class,'logout']);
    Route::middleware('role:patient')->group(function () {
        Route::get('/profile',[PatientController::class,'profile']);
        Route::put('/profile',[PatientController::class,'onboard']);
        Route::post('/coverage',[PatientController::class,'coverage']);
        Route::get('/encounters',[EncounterController::class,'encounters']);
        Route::post('/encounters',[EncounterController::class,'requestCare']);
    });
    Route::prefix('csr')->middleware('role:csr')->group(function () {
        Route::get('/queue',[CsrController::class,'csrQueue']);
        Route::post('/queue/{id}/claim',[CsrController::class,'claim'])->whereNumber('id');
        Route::get('/queue/{id}',[CsrController::class,'show'])->whereNumber('id');
    });
    Route::get('/billing/queue',[BillingController::class,'billingQueue'])->middleware('role:billing');
});

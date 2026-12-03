<?php
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CareController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web','throttle:5,1'])->group(function () {
    Route::post('/register',[AuthController::class,'register']);
    Route::post('/login',[AuthController::class,'login']);
});
Route::middleware(['web','auth:web','throttle:60,1'])->group(function () {
    Route::get('/me',[AuthController::class,'me']);
    Route::post('/logout',[AuthController::class,'logout']);
    Route::get('/profile',[CareController::class,'profile']);
    Route::put('/profile',[CareController::class,'onboard']);
    Route::post('/coverage',[CareController::class,'coverage']);
    Route::get('/encounters',[CareController::class,'encounters']);
    Route::post('/encounters',[CareController::class,'requestCare']);
    Route::get('/csr/queue',[CareController::class,'csrQueue']);
    Route::post('/csr/queue/{id}/claim',[CareController::class,'claim'])->whereNumber('id');
    Route::get('/billing/queue',[CareController::class,'billingQueue']);
});

<?php

use App\Http\Controllers\Patient\{PatientController,CoverageController,EncounterController};
use App\Http\Controllers\Patient\IdentityController;
use App\Http\Controllers\Patient\BillingController as PatientBillingController;
use App\Http\Controllers\Patient\HealthProfileController;
use App\Http\Controllers\Patient\ClinicalController as PatientClinicalController;
use App\Http\Controllers\Patient\ClinicalDocumentController as PatientDocuments;
use App\Http\Controllers\Patient\PaymentController;
use App\Http\Controllers\Patient\ScheduledDoctorController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:patient')->group(function(){
    Route::get('/profile',[PatientController::class,'profile']);
    Route::put('/profile',[PatientController::class,'onboard']);
    Route::middleware('onboarded')->group(function(){
        Route::get('/scheduled-doctors', ScheduledDoctorController::class)->middleware('identity.prototype');
        Route::post('/coverage',[CoverageController::class,'store']);
        Route::put('/coverage/{id}',[CoverageController::class,'update'])->whereNumber('id');
        Route::get('/identity',[IdentityController::class,'show'])->middleware('identity.prototype');
        Route::post('/identity',[IdentityController::class,'store'])->middleware(['identity.prototype','throttle:3,1,identity-submit']);
        Route::get('/health-profile',[HealthProfileController::class,'show'])->middleware('identity.prototype');
        Route::put('/health-profile',[HealthProfileController::class,'store'])->middleware('identity.prototype');
        Route::middleware(['identity.prototype','identity.verified'])->group(function(){
            Route::post('/encounters/{id}/demo-authorize',[PaymentController::class,'store'])->whereNumber('id')->middleware('throttle:5,1,demo-authorize');
            Route::post('/encounters/{id}/consent',[PatientClinicalController::class,'consent'])->whereNumber('id');
            Route::get('/encounters/{id}/documents',[PatientDocuments::class,'index'])->whereNumber('id');
            Route::get('/encounters/{id}/clinical',[PatientClinicalController::class,'show'])->whereNumber('id');
        });
        Route::get('/self-pay-quote',[EncounterController::class,'quote'])->middleware(['identity.prototype','identity.verified']);
        Route::get('/capacity',[EncounterController::class,'capacity'])->middleware(['identity.verified',\App\Http\Middleware\EnsureHealthProfile::class]);
    Route::get('/care-status',[EncounterController::class,'careStatus'])->middleware(['identity.verified',\App\Http\Middleware\EnsureHealthProfile::class,'identity.prototype']);
        Route::get('/encounters',[EncounterController::class,'encounters']);
        Route::get('/encounters/{id}/billing',[PatientBillingController::class,'show'])->whereNumber('id')->middleware('identity.prototype');
        Route::post('/encounters/{id}/cancel',[EncounterController::class,'cancel'])->whereNumber('id');
        Route::post('/encounters',[EncounterController::class,'requestCare'])->middleware(['identity.verified',\App\Http\Middleware\EnsureHealthProfile::class]);
    });
});

<?php

use App\Http\Controllers\Doctor\AvailabilityController;
use App\Http\Controllers\Doctor\ClinicalController as DoctorClinicalController;
use App\Http\Controllers\Doctor\ClinicalDocumentController as DoctorDocuments;
use App\Http\Controllers\Doctor\EarningsController;
use Illuminate\Support\Facades\Route;

Route::prefix('doctor')->middleware(['role:doctor','onboarded'])->group(function(){
    Route::middleware('identity.prototype')->group(function(){
        Route::get('/earnings',[EarningsController::class,'index']);
        Route::get('/completed-encounters',[DoctorDocuments::class,'history']);
        Route::get('/encounters/{id}/documents',[DoctorDocuments::class,'index'])->whereNumber('id');
        Route::post('/encounters/{id}/documents',[DoctorDocuments::class,'store'])->whereNumber('id')->middleware('throttle:10,1,clinical-document');
        Route::post('/encounters/{id}/documents/{document}/void',[DoctorDocuments::class,'void'])->whereNumber('id')->whereNumber('document')->middleware('throttle:10,1,clinical-void');
        Route::post('/encounters/{id}/amendments',[DoctorDocuments::class,'amend'])->whereNumber('id')->middleware('throttle:10,1,clinical-amendment');
        Route::get('/encounters/{id}/clinical',[DoctorClinicalController::class,'show'])->whereNumber('id');
        Route::put('/encounters/{id}/clinical',[DoctorClinicalController::class,'store'])->whereNumber('id');
        Route::post('/encounters/{id}/clinical/attest',[DoctorClinicalController::class,'attest'])->whereNumber('id')->middleware('throttle:5,1,clinical-attest');
    });
    Route::get('/availability',[AvailabilityController::class,'status']);
    Route::post('/availability/heartbeat',[AvailabilityController::class,'heartbeat'])->middleware('throttle:20,1,doctor-heartbeat');
    Route::put('/availability',[AvailabilityController::class,'update']);
    Route::post('/offers/{id}',[AvailabilityController::class,'respond'])->whereNumber('id');
});

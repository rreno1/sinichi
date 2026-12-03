<?php

use App\Http\Controllers\Consultation\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('video')->middleware(['role:patient,doctor','onboarded','identity.prototype'])->group(function(){
    Route::post('/{id}/join',[VideoController::class,'join'])->whereNumber('id')->middleware('throttle:6,1,video-join');
    Route::post('/{id}/sync',[VideoController::class,'sync'])->whereNumber('id')->middleware('throttle:30,1,video-sync');
    Route::post('/{id}/end',[VideoController::class,'end'])->whereNumber('id');
    Route::post('/{id}/complete',[VideoController::class,'complete'])->whereNumber('id')->middleware('role:doctor');
});

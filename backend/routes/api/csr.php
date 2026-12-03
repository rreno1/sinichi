<?php

use App\Http\Controllers\CSR\CsrController;
use App\Http\Controllers\CSR\BillingController as CsrBillingController;
use Illuminate\Support\Facades\Route;

Route::prefix('csr')->middleware(['role:csr','onboarded'])->group(function(){
    Route::get('/queue',[CsrController::class,'csrQueue']);
    Route::middleware('identity.prototype')->group(function(){
        Route::post('/billing/{id}/claim',[CsrBillingController::class,'claim'])->whereNumber('id');
        Route::get('/billing/{id}',[CsrBillingController::class,'show'])->whereNumber('id');
        Route::put('/billing/{id}',[CsrBillingController::class,'store'])->whereNumber('id');
        Route::post('/billing/{id}/finalize',[CsrBillingController::class,'finalize'])->whereNumber('id')->middleware('throttle:5,1,demo-finalize');
    });
});

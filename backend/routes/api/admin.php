<?php

use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Admin\IdentityReviewController;
use App\Http\Controllers\Admin\BillingRuleController;
use App\Http\Controllers\Admin\{SelfPayRateController,MembershipReviewController};
use App\Http\Controllers\Admin\FinanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->middleware(['role:admin','onboarded'])->group(function(){
    Route::prefix('identity')->middleware('identity.prototype')->group(function(){
        Route::post('/confirm',[IdentityReviewController::class,'confirm'])->middleware('throttle:5,1,identity-confirm');
        Route::post('/lock',[IdentityReviewController::class,'lock']);
        Route::middleware('identity.review')->group(function(){
            Route::get('/memberships',[MembershipReviewController::class,'index']);
            Route::get('/memberships/{id}',[MembershipReviewController::class,'show'])->whereNumber('id');
            Route::post('/memberships/{id}',[MembershipReviewController::class,'verify'])->whereNumber('id');
            Route::get('/',[IdentityReviewController::class,'index']);
            Route::get('/{id}',[IdentityReviewController::class,'show'])->whereNumber('id');
            Route::get('/{id}/image/{kind}',[IdentityReviewController::class,'image'])->whereNumber('id')->whereIn('kind',['card','selfie']);
            Route::post('/{id}/decision',[IdentityReviewController::class,'decide'])->whereNumber('id')->middleware('throttle:10,1,identity-decision');
        });
    });
    Route::middleware('identity.prototype')->group(function(){
        Route::get('/finance',[FinanceController::class,'index']);
        Route::post('/finance/encounters/{id}/refund',[FinanceController::class,'refund'])->whereNumber('id')->middleware('throttle:5,1,demo-refund');
        Route::post('/finance/earnings/{id}/payout',[FinanceController::class,'payout'])->whereNumber('id')->middleware('throttle:5,1,demo-payout');
    });
    Route::get('/self-pay-rates',[SelfPayRateController::class,'index'])->middleware('identity.prototype');
    Route::post('/self-pay-rates',[SelfPayRateController::class,'store'])->middleware(['identity.prototype','throttle:5,1,self-pay-rate']);
    Route::get('/billing-rules',[BillingRuleController::class,'index'])->middleware('identity.prototype');
    Route::post('/billing-rules',[BillingRuleController::class,'store'])->middleware(['identity.prototype','throttle:5,1,billing-rule']);
    Route::get('/doctor-shifts',[DoctorScheduleController::class,'index']);
    Route::post('/doctor-shifts',[DoctorScheduleController::class,'store']);
    Route::post('/doctors/{id}/verify',[DoctorScheduleController::class,'verify'])->whereNumber('id');
    Route::get('/staff',[StaffController::class,'index']);
    Route::post('/staff',[StaffController::class,'store'])->middleware('throttle:10,1,staff-invite');
    Route::post('/staff/{id}/invitation',[StaffController::class,'reissue'])->whereNumber('id')->middleware('throttle:10,1,staff-invite');
    Route::patch('/staff/{id}/status',[StaffController::class,'status'])->whereNumber('id');
});

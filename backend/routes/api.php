<?php
use App\Http\Controllers\Auth\{AuthController,StaffOnboardingController,PasswordController};
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Patient\{PatientController,CoverageController,EncounterController};
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Admin\IdentityReviewController;
use App\Http\Controllers\Patient\IdentityController;
use App\Http\Controllers\Doctor\AvailabilityController;
use App\Http\Controllers\CSR\CsrController;
use App\Http\Controllers\CSR\BillingController as CsrBillingController;
use App\Http\Controllers\Patient\BillingController as PatientBillingController;
use App\Http\Controllers\Admin\BillingRuleController;
use App\Http\Controllers\Admin\{SelfPayRateController,MembershipReviewController};
use App\Http\Controllers\Patient\HealthProfileController;
use App\Http\Controllers\Patient\ClinicalController as PatientClinicalController;
use App\Http\Controllers\Doctor\ClinicalController as DoctorClinicalController;
use App\Http\Controllers\Consultation\VideoController;
use App\Http\Controllers\Doctor\ClinicalDocumentController as DoctorDocuments;
use App\Http\Controllers\Patient\ClinicalDocumentController as PatientDocuments;

use App\Http\Controllers\Patient\PaymentController;
use App\Http\Controllers\Doctor\EarningsController;
use App\Http\Controllers\Admin\FinanceController;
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
        Route::middleware('role:patient')->group(function(){
            Route::get('/profile',[PatientController::class,'profile']);
            Route::put('/profile',[PatientController::class,'onboard']);
            Route::middleware('onboarded')->group(function(){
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
                Route::get('/encounters',[EncounterController::class,'encounters']);
                Route::get('/encounters/{id}/billing',[PatientBillingController::class,'show'])->whereNumber('id')->middleware('identity.prototype');
                Route::post('/encounters/{id}/cancel',[EncounterController::class,'cancel'])->whereNumber('id');
                Route::post('/encounters',[EncounterController::class,'requestCare'])->middleware(['identity.verified',\App\Http\Middleware\EnsureHealthProfile::class]);
            });
        });
        Route::prefix('video')->middleware(['role:patient,doctor','onboarded','identity.prototype'])->group(function(){
            Route::post('/{id}/join',[VideoController::class,'join'])->whereNumber('id')->middleware('throttle:6,1,video-join');
            Route::post('/{id}/sync',[VideoController::class,'sync'])->whereNumber('id')->middleware('throttle:30,1,video-sync');
            Route::post('/{id}/end',[VideoController::class,'end'])->whereNumber('id');
            Route::post('/{id}/complete',[VideoController::class,'complete'])->whereNumber('id')->middleware('role:doctor');
        });
        Route::prefix('csr')->middleware(['role:csr','onboarded'])->group(function(){
            Route::get('/queue',[CsrController::class,'csrQueue']);
            Route::middleware('identity.prototype')->group(function(){
                Route::post('/billing/{id}/claim',[CsrBillingController::class,'claim'])->whereNumber('id');
                Route::get('/billing/{id}',[CsrBillingController::class,'show'])->whereNumber('id');
                Route::put('/billing/{id}',[CsrBillingController::class,'store'])->whereNumber('id');
                Route::post('/billing/{id}/finalize',[CsrBillingController::class,'finalize'])->whereNumber('id')->middleware('throttle:5,1,demo-finalize');
            });
        });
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
        });
    });
});

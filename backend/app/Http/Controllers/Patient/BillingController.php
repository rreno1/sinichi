<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class BillingController extends Controller{
    public function show(Request $r,int $id){
        $e=$r->user()->encounters()->whereKey($id)->firstOrFail();
        $draft=null;
        if(!in_array($e->status,['expired','cancelled','interrupted'],true)){
            $draft=$e->self_pay_rate_id?['eligibility'=>'self_pay','estimated_charge_centavos'=>$e->self_pay_centavos,'deduction_centavos'=>0]:$e->billingDraft?->patientSummary();
        }
        return response()->json(['draft'=>$draft,'charge_collected'=>false,'is_payable'=>false,'invoice'=>$e->invoice?->summary(),'demo_only'=>true,'encounter_status'=>$e->status,'video_ready'=>app(\App\Services\FinancialService::class)->ready($e)]);
    }
}

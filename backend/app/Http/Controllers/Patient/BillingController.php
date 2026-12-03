<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
class BillingController extends Controller {
    public function show(Request $r,int $id){
        $e=$r->user()->encounters()->whereKey($id)->firstOrFail();
        $draft=in_array($e->status,['expired','cancelled'],true)?null:$e->billingDraft?->patientSummary();
        return response()->json(['draft'=>$draft,'charge_collected'=>false,'is_payable'=>false]);
    }
}

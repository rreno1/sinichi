<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Services\{DispatchService,BillingService};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class PaymentController extends Controller{
    public function store(Request $r,int $id,DispatchService $dispatch,BillingService $billing){
        $d=$r->validate(['invoice_id'=>'required|integer','accepted'=>'accepted','password'=>'required|string|max:255|current_password:web']);
        return $dispatch->transaction(function()use($r,$id,$d,$billing){
            $e=$r->user()->encounters()->whereKey($id)->where('status','completed')->firstOrFail();
            $invoice=$e->invoice()->firstOrFail();
            abort_unless($invoice->id===(int)$d['invoice_id'],409,'Invoice changed.');
            abort_if($invoice->amount_centavos===0,409,'No payment required.');
            $p=$invoice->payment()->firstOrCreate([],['reference'=>(string)Str::uuid(),'amount_centavos'=>$invoice->amount_centavos,'accepted_at'=>now(),'simulated_at'=>now()]);
            if($p->wasRecentlyCreated)$billing->audit($e,$r->user()->id,'demo_payment_recorded',null,['amount_centavos'=>$p->amount_centavos]);
            return response()->json(['invoice'=>$invoice->fresh()->summary(),'charge_collected'=>false,'demo_only'=>true]);
        },3);
    }
}

<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Encounter,DoctorEarning,ConsultationInvoice};
use App\Services\{DispatchService,BillingService};
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class FinanceController extends Controller{
    public function index(){
        $invoices=ConsultationInvoice::with(['payment.refund','authorization'])->latest('id')->paginate(20,['*'],'invoice_page');
        $earnings=DoctorEarning::with('payout')->latest('id')->paginate(20,['*'],'earning_page');
        return response()->json(['invoices'=>$invoices->through(fn($i)=>$i->summary()+['encounter_id'=>$i->encounter_id]),'earnings'=>$earnings->through(fn($e)=>$e->summary()),'demo_only'=>true]);
    }
    public function refund(Request $r,int $id,DispatchService $dispatch,BillingService $billing){
        $d=$r->validate(['reason'=>'required|string|max:1000','password'=>'required|string|max:255|current_password:web','confirmed'=>'accepted']);
        return $dispatch->transaction(function()use($r,$id,$d,$billing){
            $e=Encounter::whereKey($id)->firstOrFail();$invoice=$e->invoice()->firstOrFail();$p=$invoice->payment()->firstOrFail();
            $refund=$p->refund()->firstOrCreate([],['actor_id'=>$r->user()->id,'amount_centavos'=>$p->amount_centavos,'reason'=>$d['reason'],'simulated_at'=>now()]);
            if($refund->wasRecentlyCreated)$billing->audit($e,$r->user()->id,'demo_refund_recorded',null,['amount_centavos'=>$refund->amount_centavos]);
            return response()->json(['invoice'=>$invoice->fresh()->summary(),'demo_only'=>true]);
        });
    }
    public function payout(Request $r,int $id,DispatchService $dispatch,BillingService $billing){
        $r->validate(['password'=>'required|string|max:255|current_password:web','confirmed'=>'accepted']);
        return $dispatch->transaction(function()use($r,$id,$billing){
            $earning=DoctorEarning::findOrFail($id);
            $e=$earning->encounter;
            abort_unless($e->status==='completed'&&(int)$e->doctor_id===(int)$earning->doctor_id&&$e->doctor_fee_centavos===$earning->amount_centavos,409,'Earning must match completed service.');
            $p=$earning->payout()->firstOrCreate([],['actor_id'=>$r->user()->id,'amount_centavos'=>$earning->amount_centavos,'reference'=>(string)Str::uuid(),'simulated_at'=>now()]);
            if($p->wasRecentlyCreated)$billing->audit($e,$r->user()->id,'demo_payout_recorded',null,['amount_centavos'=>$p->amount_centavos]);
            return response()->json(['earning'=>$earning->fresh()->summary(),'demo_only'=>true]);
        });
    }
}

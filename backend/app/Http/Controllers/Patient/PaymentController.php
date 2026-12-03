<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Services\{DispatchService,FinancialService};
use Illuminate\Http\Request;
class PaymentController extends Controller{
    public function store(Request $r,int $id,DispatchService $dispatch,FinancialService $finance){
        $d=$r->validate(['invoice_id'=>'nullable|integer','expected_centavos'=>'required|integer|min:0','network'=>'nullable|in:visa,mastercard','accepted'=>'accepted','password'=>'required|string|max:255|current_password:web']);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$finance){
            $dispatch->sweep();
            $e=$r->user()->encounters()->whereKey($id)->where('status','reserved')->firstOrFail();
            abort_unless($e->doctor?->account_status==='active'&&$e->doctor->doctorAvailability()->whereNotNull('credential_reviewed_at')->where('heartbeat_at','>=',now()->subSeconds(45))->exists(),409,'Doctor not ready.');
            $invoice=$e->coverage_id?$e->invoice()->firstOrFail():$finance->prepareSelfPay($e,$r->user()->id);
            abort_unless($invoice->amount_centavos===(int)$d['expected_centavos']&&(!$e->coverage_id||$invoice->id===(int)($d['invoice_id']??0)),409,'Price changed. Review checkout.');
            $finance->authorize($e,$invoice,$d['network']??null,$r->user()->id);
            return response()->json(['invoice'=>$invoice->fresh()->summary(),'charge_collected'=>false,'demo_only'=>true,'video_ready'=>$finance->ready($e)]);
        });
    }
}

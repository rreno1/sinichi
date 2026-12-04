<?php
namespace App\Http\Controllers\CSR;
use App\Http\Controllers\Controller;
use App\Models\{BillingRule,Encounter};
use App\Services\BillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class BillingController extends Controller {
    private function allowed(){return ['queued','offered','reserved','consulting','completed'];}
    public function claim(Request $r,int $id,BillingService $billing){
        return DB::transaction(function()use($r,$id,$billing){
            $e=Encounter::where('service','telehealth')->whereIn('status',$this->allowed())->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($e->csr_id!==null && (int)$e->csr_id!==$r->user()->id,409,'Another CSR is handling this case.');
            if($e->csr_id===null){$e->forceFill(['csr_id'=>$r->user()->id])->save();$billing->audit($e,$r->user()->id,'claimed');}
            return response()->json(['id'=>$e->id]);
        },3);
    }
    public function show(Request $r,int $id,BillingService $billing){
        return DB::transaction(function()use($r,$id,$billing){
            $e=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->where('service','telehealth')->whereNotNull('coverage_id')->whereIn('status',$this->allowed())->lockForUpdate()->firstOrFail();
            $billing->audit($e,$r->user()->id,'billing_viewed');
            $draft=$e->billingDraft;
            $draftClinic=$draft?->billing_rule_id
                ? $draft->rule()->first(['clinic_code','clinic_name'])
                : null;
            return response()->json(['id'=>$e->id,'status'=>$e->status,'patient'=>['name'=>$e->user->name,'member_number'=>$e->coverage?->member_number],'draft'=>$draft,
                'draft_clinic'=>$draftClinic,
                'rules'=>BillingRule::select('clinic_code','clinic_name')->distinct()->orderBy('clinic_name')->limit(100)->get()]);
        });
    }
    public function finalize(Request $r,int $id,\App\Services\DispatchService $dispatch,\App\Services\FinancialService $finance){
        $d=$r->validate(['version'=>'required|integer|min:1','reconciled'=>'accepted','password'=>'required|string|max:255|current_password:web']);
        return $dispatch->transaction(function()use($r,$id,$d,$finance){
            $e=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->where('service','telehealth')->whereNotNull('coverage_id')->lockForUpdate()->firstOrFail();
            return response()->json(['invoice'=>$finance->finalizeCovered($e,$r->user()->id,(int)$d['version'])->summary()]);
        });
    }
    public function store(Request $r,int $id,BillingService $billing){
        $d=$r->validate(['version'=>'required|integer|min:0','eligibility'=>['required',Rule::in(['confirmed','unconfirmed','not_covered'])],
            'eligibility_reference'=>'required|string|max:150','clinic_code'=>'required_if:eligibility,confirmed|nullable|string|max:80',
            'prior_copay_centavos'=>'required_if:eligibility,confirmed|nullable|integer|min:0|max:100000000','confirmed'=>'accepted']);
        return app(\App\Services\DispatchService::class)->transaction(function()use($r,$id,$d,$billing){
            $e=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->where('service','telehealth')->whereNotNull('coverage_id')->whereIn('status',$this->allowed())->lockForUpdate()->firstOrFail();
            abort_if($e->invoice()->exists(),409,'Finalized invoice is immutable.');
            $draft=$e->billingDraft()->first();
            abort_unless((int)($draft?->version??0)===(int)$d['version'],409,'Billing draft changed. Reload the case.');
            $date=$e->created_at->copy()->setTimezone('Asia/Manila')->toDateString();
            $rule=null;$charge=null;$prior=null;
            if($d['eligibility']==='confirmed'){
                abort_unless($e->user->verifiedPhilHealth()&&$e->coverage?->verification_status==='verified',409,'Verified membership required.');
                $rule=$billing->currentRule($d['clinic_code'],$date);
                abort_unless($rule,409,'No current reviewed billing rule for this clinic and date.');
                $prior=(int)$d['prior_copay_centavos'];$charge=$billing->estimate($rule,$prior);
            }
            $draft=$e->billingDraft()->updateOrCreate([],['billing_rule_id'=>$rule?->id,'reviewed_by'=>$r->user()->id,'eligibility'=>$d['eligibility'],'eligibility_reference'=>$d['eligibility_reference'],'benefit_date'=>$date,'prior_copay_centavos'=>$prior,'estimated_charge_centavos'=>$charge,'version'=>(int)$d['version']+1]);
            $e->forceFill(['billing_status'=>'draft'])->save();
            $billing->audit($e,$r->user()->id,'draft_saved',$draft->version,$draft->only(['billing_rule_id','eligibility','benefit_date','prior_copay_centavos','estimated_charge_centavos']));
            return response()->json(['draft'=>$draft]);
        });
    }
}

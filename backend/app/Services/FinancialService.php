<?php
namespace App\Services;
use App\Models\{Encounter,ConsultationInvoice};
class FinancialService{
    public function __construct(private BillingService $billing){}
    public function assertDemo():void{abort_unless(app()->environment(['local','testing']),503,'Financial simulation is disabled.');}
    // Called under the dispatch transaction by completion or by an authorized CSR.
    public function onCompletion(Encounter $e,int $actor):void{
        $this->assertDemo();
        abort_unless($e->status==='completed'&&$e->clinicalNote()->where('status','attested')->exists()&&$e->videoRoom()->where('state','ended')->where('end_reason','participant_ended')->whereNotNull('connected_at')->exists(),409,'Documented completion required.');
        $invoice=$e->invoice()->firstOrFail();
        $auth=$invoice->authorization()->first();
        if($invoice->amount_centavos>0){
            abort_unless($auth&&$auth->amount_centavos===$invoice->amount_centavos&&in_array($auth->status,['authorized','captured'],true),409,'Valid card authorization required.');
            if($auth->status==='authorized'){
                abort_if($auth->expires_at->lte(now()),409,'Authorization expired.');
                $p=$invoice->payment()->firstOrCreate([],['reference'=>(string)\Illuminate\Support\Str::uuid(),'amount_centavos'=>$invoice->amount_centavos,'accepted_at'=>$auth->authorized_at,'simulated_at'=>now()]);
                $auth->update(['status'=>'captured','captured_at'=>now()]);
                $this->billing->audit($e,$actor,'demo_card_captured',null,['amount_centavos'=>$p->amount_centavos]);
            }
        }
        if($e->doctor_shift_id&&$e->doctor_id&&$e->doctor_fee_centavos!==null){
            $earning=$e->doctorEarning()->firstOrCreate([],['doctor_id'=>$e->doctor_id,'doctor_shift_id'=>$e->doctor_shift_id,'amount_centavos'=>$e->doctor_fee_centavos,'earned_at'=>now()]);
            if($earning->wasRecentlyCreated)$this->billing->audit($e,$actor,'demo_earning_created',null,['amount_centavos'=>$earning->amount_centavos]);
        }
    }
    public function ready(Encounter $e):bool{
        if(!in_array($e->status,['reserved','consulting'],true))return false;
        $invoice=$e->invoice()->first();
        if(!$invoice)return false;
        if($invoice->amount_centavos===0)return true;
        return $invoice->authorization()->where('status','authorized')->where('amount_centavos',$invoice->amount_centavos)->where('expires_at','>',now())->exists();
    }
    public function prepareSelfPay(Encounter $e,int $actor):ConsultationInvoice{
        $this->assertDemo();
        abort_unless($e->status==='reserved'&&$e->doctor_id&&$e->connection_deadline?->gt(now())&&$e->self_pay_rate_id&&!$e->coverage_id&&$e->price_accepted_at&&$e->self_pay_centavos!==null,409,'Valid reserved self-pay encounter required.');
        return $this->finalize($e,$actor,['basis'=>'self_pay','amount_centavos'=>(int)$e->self_pay_centavos,'self_pay_rate_id'=>$e->self_pay_rate_id]);
    }
    public function authorize(Encounter $e,ConsultationInvoice $invoice,?string $network,int $actor):void{
        $this->assertDemo();
        abort_unless($e->status==='reserved'&&$e->doctor_id&&$e->connection_deadline?->gt(now()),409,'Doctor reservation expired.');
        if($invoice->amount_centavos===0)return;
        abort_unless(in_array($network,['visa','mastercard'],true),422,'Only Visa and Mastercard are supported.');
        $a=$invoice->authorization()->first();
        if($a){
            abort_unless($a->status==='authorized'&&$a->network===$network&&$a->expires_at->gt(now()),409,'Authorization already exists or expired.');
            return;
        }
        abort_if($invoice->payment()->exists(),409,'Payment already captured.');
        $invoice->authorization()->create(['reference'=>(string)\Illuminate\Support\Str::uuid(),'network'=>$network,'amount_centavos'=>$invoice->amount_centavos,'status'=>'authorized','authorized_at'=>now(),'expires_at'=>now()->addHours(3)]);
        $this->billing->audit($e,$actor,'demo_card_authorized',null,['amount_centavos'=>$invoice->amount_centavos,'network'=>$network]);
    }
    public function sweep():bool{
        $interrupted=false;
        \App\Models\DemoCardAuthorization::where('status','authorized')->where(function($q){
            $q->where('expires_at','<=',now())->orWhereHas('invoice.encounter',fn($e)=>$e->whereIn('status',['cancelled','expired','interrupted']));
        })->with('invoice.encounter')->chunkById(100,function($rows)use(&$interrupted){
            foreach($rows as $a){
                $e=$a->invoice->encounter;
                $a->update(['status'=>'released','released_at'=>now(),'release_reason'=>$a->expires_at->lte(now())?'authorization_expired':'service_not_completed']);
                if(in_array($e->status,['reserved','consulting'],true)){$e->forceFill(['status'=>'interrupted'])->save();$interrupted=true;}
                $this->billing->audit($e,$e->user_id,'demo_card_released_system',null,['amount_centavos'=>$a->amount_centavos,'reason'=>$a->release_reason]);
            }
        });
        return $interrupted;
    }
    private function finalize(Encounter $e,int $actor,array $data):ConsultationInvoice{
        $invoice=$e->invoice()->firstOrCreate([],$data+['currency'=>'PHP','finalized_at'=>now(),'finalized_by'=>$actor]);
        if($invoice->wasRecentlyCreated){
            $e->forceFill(['billing_status'=>'finalized'])->save();
            $this->billing->audit($e,$actor,'demo_invoice_finalized',$invoice->draft_version,['amount_centavos'=>$invoice->amount_centavos,'basis'=>$invoice->basis]);
        }
        return $invoice;
    }
    public function finalizeCovered(Encounter $e,int $actor,int $version):ConsultationInvoice{
        $this->assertDemo();
        abort_unless($e->status==='reserved'&&$e->doctor_id&&$e->connection_deadline?->gt(now())&&$e->coverage_id,409,'Active doctor reservation required.');
        if($existing=$e->invoice()->first()){
            abort_unless($existing->draft_version===$version,409,'Invoice already finalized.');
            return $existing;
        }
        $draft=$e->billingDraft()->firstOrFail();
        abort_unless($draft->version===$version&&$draft->eligibility==='confirmed'&&$draft->estimated_charge_centavos!==null&&$draft->prior_copay_centavos!==null&&$e->user->verifiedPhilHealth()&&$e->coverage?->verification_status==='verified',409,'Confirm current eligibility and draft.');
        $rule=$draft->rule;
        abort_unless($rule&&$this->billing->currentRule($rule->clinic_code,$draft->benefit_date)?->id===$rule->id,409,'Review current rule and recalculate.');
        // Local simulation: prior co-payment must be independently reconciled with partner records.
        // Conservative check against locally finalized annual amounts, including unpaid invoices.
        $year=substr($draft->benefit_date,0,4);
        $local=ConsultationInvoice::query()->join('encounters','encounters.id','=','consultation_invoices.encounter_id')
            ->join('billing_drafts','billing_drafts.encounter_id','=','encounters.id')
            ->where('encounters.user_id',$e->user_id)->whereNotIn('encounters.status',['cancelled','expired','interrupted'])->where('consultation_invoices.basis','philhealth')
            ->whereBetween('billing_drafts.benefit_date',[$year.'-01-01',$year.'-12-31'])->sum('consultation_invoices.amount_centavos');
        abort_if($draft->prior_copay_centavos<$local,409,'Reconcile prior annual co-payments with existing invoices.');
        $charge=$this->billing->estimate($rule,$draft->prior_copay_centavos);
        abort_unless($charge===$draft->estimated_charge_centavos,409,'Recalculate the draft.');
        return $this->finalize($e,$actor,['basis'=>'philhealth','amount_centavos'=>$charge,'billing_rule_id'=>$rule->id,'draft_version'=>$version]);
    }
}

<?php
namespace App\Services;
use App\Models\{Encounter,ConsultationInvoice};
class FinancialService{
    public function __construct(private BillingService $billing){}
    public function assertDemo():void{abort_unless(app()->environment(['local','testing']),503,'Financial simulation is disabled.');}
    // Called under the dispatch transaction by completion or by an authorized CSR.
    public function onCompletion(Encounter $e,int $actor):void{
        $this->assertDemo();
        abort_unless($e->status==='completed'&&$e->clinicalNote()->where('status','attested')->exists()&&$e->videoRoom()->where('state','ended')->whereNotNull('connected_at')->exists(),409,'Documented completion required.');
        if($e->doctor_shift_id&&$e->doctor_id&&$e->doctor_fee_centavos!==null){
            $earning=$e->doctorEarning()->firstOrCreate([],['doctor_id'=>$e->doctor_id,'doctor_shift_id'=>$e->doctor_shift_id,'amount_centavos'=>$e->doctor_fee_centavos,'earned_at'=>now()]);
            if($earning->wasRecentlyCreated)$this->billing->audit($e,$actor,'demo_earning_created',null,['amount_centavos'=>$earning->amount_centavos]);
        }
        if($e->self_pay_rate_id&&!$e->coverage_id&&$e->price_accepted_at&&$e->self_pay_centavos!==null){
            $this->finalize($e,$actor,['basis'=>'self_pay','amount_centavos'=>(int)$e->self_pay_centavos,'self_pay_rate_id'=>$e->self_pay_rate_id]);
        }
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
        abort_unless($e->status==='completed'&&$e->coverage_id&&$e->clinicalNote()->where('status','attested')->exists()&&$e->videoRoom()->where('state','ended')->whereNotNull('connected_at')->exists(),409,'Completed covered consultation required.');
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
            ->where('encounters.user_id',$e->user_id)->where('consultation_invoices.basis','philhealth')
            ->whereBetween('billing_drafts.benefit_date',[$year.'-01-01',$year.'-12-31'])->sum('consultation_invoices.amount_centavos');
        abort_if($draft->prior_copay_centavos<$local,409,'Reconcile prior annual co-payments with existing invoices.');
        $charge=$this->billing->estimate($rule,$draft->prior_copay_centavos);
        abort_unless($charge===$draft->estimated_charge_centavos,409,'Recalculate the draft.');
        return $this->finalize($e,$actor,['basis'=>'philhealth','amount_centavos'=>$charge,'billing_rule_id'=>$rule->id,'draft_version'=>$version]);
    }
}

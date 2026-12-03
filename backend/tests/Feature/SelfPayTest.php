<?php
use App\Models\{User,SelfPayRate,IdentityVerification,Encounter};
it('supports identity-only patients and immutable automatic full-price estimates',function(){
    $p=User::factory()->onboarded()->create();
    IdentityVerification::factory()->approved()->create(['user_id'=>$p->id,'coverage_id'=>null,'id_type'=>'national_id']);
    \App\Models\PatientHealthProfile::factory()->create(['user_id'=>$p->id]);
    availableDoctor();
    $rate=SelfPayRate::factory()->create(['amount_centavos'=>33333]);
    $this->actingAs($p)->getJson('/api/self-pay-quote')->assertOk()->assertJsonPath('rate.amount_centavos',33333);
    $d=syntheticRequest($p)+['self_pay_rate_id'=>$rate->id,'accept_price'=>true,'self_pay_centavos'=>1];
    $this->postJson('/api/encounters',array_replace($d,['self_pay_rate_id'=>999]))->assertConflict();
    $id=$this->postJson('/api/encounters',$d)->assertCreated()->json('id');
    SelfPayRate::factory()->create(['amount_centavos'=>44444]);
    $this->getJson('/api/encounters/'.$id.'/billing')->assertOk()->assertJsonPath('draft.estimated_charge_centavos',33333)->assertJsonPath('draft.deduction_centavos',0)->assertJsonPath('is_payable',false);
    $this->actingAs(User::factory()->csr()->onboarded()->create())->getJson('/api/csr/queue')->assertJsonCount(0,'data');
});

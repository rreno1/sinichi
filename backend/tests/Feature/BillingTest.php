<?php
use App\Models\{BillingRule,Coverage,Encounter,IdentityVerification,User};
use App\Services\BillingService;
function billingCase():Encounter{
    $patient=User::factory()->onboarded()->create();
    $coverage=Coverage::factory()->create(['user_id'=>$patient->id,'verification_status'=>'verified']);
    IdentityVerification::factory()->approved()->create(['user_id'=>$patient->id,'coverage_id'=>$coverage->id]);
    return Encounter::factory()->create(['user_id'=>$patient->id,'coverage_id'=>$coverage->id,'status'=>'reserved']);
}
it('caps estimates at the remaining annual allowance and never charges a covered public service',function(){
    $service=app(BillingService::class);
    $private=BillingRule::factory()->make();
    expect($service->estimate($private,85000))->toBe(5000)->and($service->estimate($private,91000))->toBe(0)->and($service->estimate($private,0))->toBe(20000);
    expect($service->estimate(BillingRule::factory()->make(['provider_type'=>'public']),0))->toBe(0);
});
it('enforces assignment ownership and computes an auditable draft on the server',function(){
    $e=billingCase();$rule=BillingRule::factory()->create();$csr=User::factory()->csr()->onboarded()->create();
    $this->actingAs($e->user)->postJson('/api/csr/billing/'.$e->id.'/claim')->assertForbidden();
    $this->actingAs($csr)->postJson('/api/csr/billing/'.$e->id.'/claim')->assertOk();
    $this->actingAs(User::factory()->csr()->onboarded()->create())->postJson('/api/csr/billing/'.$e->id.'/claim')->assertConflict();
    $this->getJson('/api/csr/billing/'.$e->id)->assertNotFound();
    $this->actingAs($csr);
    $data=['version'=>0,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>85000,'eligibility_reference'=>'DEMO','confirmed'=>true,'estimated_charge_centavos'=>999999];
    $this->putJson('/api/csr/billing/'.$e->id,$data)->assertOk()->assertJsonPath('draft.estimated_charge_centavos',5000)->assertJsonMissingPath('draft.eligibility_reference');
    $this->putJson('/api/csr/billing/'.$e->id,$data)->assertConflict();
    $this->getJson('/api/csr/billing/'.$e->id)->assertOk()
        ->assertJsonPath('draft_clinic.clinic_code',$rule->clinic_code)
        ->assertJsonPath('draft_clinic.clinic_name',$rule->clinic_name)
        ->assertJsonMissingPath('draft_clinic.partner_reference')
        ->assertJsonMissingPath('draft.eligibility_reference');
    $this->actingAs($e->user)->getJson('/api/encounters/'.$e->id.'/billing')->assertOk()->assertJsonPath('is_payable',false)->assertJsonPath('draft.estimated_charge_centavos',5000);
    $this->actingAs(User::factory()->onboarded()->create())->getJson('/api/encounters/'.$e->id.'/billing')->assertNotFound();
});
it('fails closed for stale rules and preserves unknown eligibility without a charge',function(){
    $e=billingCase();$rule=BillingRule::factory()->create(['effective_from'=>now('Asia/Manila')->subDays(40)->toDateString(),'review_due_on'=>now('Asia/Manila')->subDay()->toDateString()]);
    $this->actingAs(User::factory()->csr()->onboarded()->create())->postJson('/api/csr/billing/'.$e->id.'/claim')->assertOk();
    $d=['version'=>0,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>0,'eligibility_reference'=>'DEMO','confirmed'=>true];
    $this->putJson('/api/csr/billing/'.$e->id,$d)->assertConflict();
    $this->putJson('/api/csr/billing/'.$e->id,array_replace($d,['eligibility'=>'unconfirmed']))->assertOk()->assertJsonPath('draft.estimated_charge_centavos',null);
});

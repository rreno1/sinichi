<?php
use App\Models\{User,IdentityVerification};
it('allows health onboarding before identity approval and blocks dispatch until both are complete',function(){
    $p=User::factory()->onboarded()->create();
    $this->actingAs($p)->getJson('/api/health-profile')->assertOk()->assertJsonPath('profile',null);
    $this->putJson('/api/health-profile',['version'=>0,'allergies'=>null,'conditions'=>null,'medications'=>null,'history'=>null])->assertOk();
    $this->getJson('/api/capacity')->assertForbidden();
    $other=User::factory()->onboarded()->create();
    IdentityVerification::factory()->approved()->create(['user_id'=>$other->id,'coverage_id'=>null,'id_type'=>'national_id']);
    $this->actingAs($other)->getJson('/api/capacity')->assertUnprocessable();
    $this->putJson('/api/health-profile',['version'=>0,'allergies'=>null,'conditions'=>null,'medications'=>null,'history'=>null])->assertOk();
    $this->getJson('/api/capacity')->assertOk();
});

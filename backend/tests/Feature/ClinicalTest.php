<?php
use App\Models\{User,Encounter};
use Illuminate\Support\Facades\DB;
function clinicalCase():array{
    $p=verifiedPatient();$doctor=availableDoctor();
    $e=Encounter::factory()->create(['user_id'=>$p->id,'coverage_id'=>$p->coverages()->first()->id,'status'=>'reserved','doctor_id'=>$doctor->id,'connection_deadline'=>now()->addMinutes(5)]);
    return [$p,$doctor,$e];
}
it('restricts clinical data to the patient and assigned credential-reviewed doctor and encrypts drafts',function(){
    [$p,$doctor,$e]=clinicalCase();$path='/api/doctor/encounters/'.$e->id.'/clinical';
    $this->actingAs($p)->putJson('/api/health-profile',['version'=>1,'allergies'=>'Synthetic allergy','conditions'=>null,'medications'=>null,'history'=>null])->assertOk();
    $this->actingAs(User::factory()->admin()->onboarded()->create())->getJson($path)->assertForbidden();
    $this->actingAs(User::factory()->csr()->onboarded()->create())->getJson($path)->assertForbidden();
    $this->actingAs(availableDoctor())->getJson($path)->assertNotFound();
    $this->actingAs($doctor)->getJson($path)->assertOk()->assertJsonPath('patient.health_profile.allergies','Synthetic allergy');
    $this->putJson($path,['version'=>0,'subjective'=>'Synthetic notes'])->assertOk()->assertJsonPath('note.version',1);
    $this->putJson($path,['version'=>0,'subjective'=>'Stale'])->assertConflict();
    expect(DB::table('clinical_notes')->value('subjective'))->not->toBe('Synthetic notes');
    $this->actingAs($p)->getJson('/api/encounters/'.$e->id.'/clinical')->assertJsonPath('summary',null);
    expect(DB::table('clinical_access_logs')->where('action','clinical_viewed')->count())->toBe(1);
});
it('requires consent and an active consultation for immutable prototype attestation',function(){
    [$p,$doctor,$e]=clinicalCase();$path='/api/doctor/encounters/'.$e->id.'/clinical';
    $fields=array_fill_keys(\App\Models\ClinicalNote::FIELDS,'Synthetic clinical entry');
    $this->actingAs($doctor)->putJson($path,$fields+['version'=>0])->assertOk();
    $d=['version'=>1,'password'=>'password','confirmed'=>true];
    $this->postJson($path.'/attest',$d)->assertConflict();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/consent',['accepted'=>true,'notice_version'=>'telehealth-demo-v1'])->assertOk();
    $e->forceFill(['status'=>'consulting'])->save();
    $this->actingAs($doctor)->postJson($path.'/attest',$d)->assertOk()->assertJsonPath('note.status','attested');
    $this->putJson($path,['version'=>2,'subjective'=>'Overwrite'])->assertConflict();
    $this->actingAs($p)->getJson('/api/encounters/'.$e->id.'/clinical')->assertJsonPath('summary.patient_summary','Synthetic clinical entry')->assertJsonMissingPath('summary.subjective');
    expect($e->fresh()->status)->toBe('consulting');
});

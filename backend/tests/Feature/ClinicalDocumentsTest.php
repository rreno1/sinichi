<?php
use App\Models\{ClinicalNote,Encounter,User};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function attestedDocumentCase():array{
    $patient=verifiedPatient();$doctor=availableDoctor();
    $e=Encounter::factory()->create(['user_id'=>$patient->id,'doctor_id'=>$doctor->id,'status'=>'completed']);
    $e->consultationConsent()->create(['user_id'=>$patient->id,'notice_version'=>'telehealth-demo-v1','accepted_at'=>now()]);
    $note=$e->clinicalNote()->create(array_fill_keys(ClinicalNote::FIELDS,'Synthetic original')+['doctor_id'=>$doctor->id,'status'=>'attested','version'=>2,'attested_at'=>now()]);
    return [$patient,$doctor,$e,$note];
}
function demoReferral():array{return ['request_key'=>(string)Str::uuid(),'note_version'=>2,'kind'=>'referral','destination'=>'Synthetic clinic','reason'=>'Synthetic referral','urgency'=>'routine','instructions'=>'Demonstration only','password'=>'password','confirmed'=>true];}
it('protects scoped immutable document previews and prevents duplicate writes',function(){
    [$p,$doctor,$e,$note]=attestedDocumentCase();$path='/api/doctor/encounters/'.$e->id.'/documents';$d=demoReferral();
    $this->actingAs(User::factory()->admin()->onboarded()->create())->postJson($path,$d)->assertForbidden();
    $this->actingAs(availableDoctor())->postJson($path,$d)->assertNotFound();
    $this->actingAs($doctor)->postJson($path,$d)->assertCreated()->assertJsonPath('document.prototype_only',true);
    $this->postJson($path,$d)->assertOk();
    $this->postJson($path,array_replace($d,['reason'=>'Changed']))->assertConflict();
    expect($e->clinicalDocuments()->count())->toBe(1);
    $doc=$e->clinicalDocuments()->first();
    expect(DB::table('clinical_documents')->value('payload'))->not->toContain('Synthetic referral');
    $this->postJson($path.'/'.$doc->id.'/void',['password'=>'password','confirmed'=>true,'reason'=>'Synthetic correction'])->assertOk()->assertJsonPath('document.voided',true);
    expect($doc->fresh()->payload['reason'])->toBe('Synthetic referral');
    $this->actingAs($p)->getJson('/api/encounters/'.$e->id.'/documents')->assertOk()->assertJsonPath('documents.0.voided',true);
    $this->actingAs(verifiedPatient())->getJson('/api/encounters/'.$e->id.'/documents')->assertNotFound();
});
it('adds append-only amendments without altering the original or exposing internal corrections',function(){
    [$p,$doctor,$e,$note]=attestedDocumentCase();$path='/api/doctor/encounters/'.$e->id.'/amendments';
    $d=['request_key'=>(string)Str::uuid(),'note_version'=>2,'field'=>'patient_summary','correction'=>'Synthetic correction','reason'=>'Synthetic reason','password'=>'password','confirmed'=>true];
    $this->actingAs($doctor)->postJson($path,$d)->assertCreated();
    $this->postJson($path,$d)->assertOk();
    $this->postJson($path,array_replace($d,['request_key'=>(string)Str::uuid(),'field'=>'assessment','correction'=>'Private synthetic correction']))->assertCreated();
    expect($note->fresh()->patient_summary)->toBe('Synthetic original')->and($note->amendments()->count())->toBe(2);
    $this->actingAs($p)->getJson('/api/encounters/'.$e->id.'/documents')->assertOk()->assertJsonCount(1,'summary_amendments')->assertJsonPath('summary_amendments.0.correction','Synthetic correction');
});
it('requires all prescription fields and the non-controlled declaration',function(){
    [$p,$doctor,$e,$note]=attestedDocumentCase();$path='/api/doctor/encounters/'.$e->id.'/documents';
    $d=['request_key'=>(string)Str::uuid(),'note_version'=>2,'kind'=>'prescription','items'=>[array_fill_keys(['generic_name','strength','form','dose','route','frequency','duration','quantity'],'SYNTHETIC')],'password'=>'password','confirmed'=>true];
    $this->actingAs($doctor)->postJson($path,$d)->assertUnprocessable();
    $this->postJson($path,$d+['non_controlled_confirmed'=>true])->assertCreated();
});

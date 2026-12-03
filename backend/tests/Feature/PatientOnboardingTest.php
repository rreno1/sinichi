<?php
use App\Models\{User,PatientProfile,Dependent,Coverage,Encounter,AssistanceRequest};
it('requires full onboarding and stores address encrypted',function(){
    $patient=User::factory()->create();
    $this->actingAs($patient);
    $data=['birth_date'=>'1990-01-01','phone'=>'00000000000','consent'=>true];
    $this->putJson('/api/profile',$data)->assertUnprocessable();
    $this->putJson('/api/profile',$data+['address'=>'Synthetic address'])->assertOk();
    expect($patient->patientProfile()->first()->getRawOriginal('address'))->not->toBe('Synthetic address');
});
it('isolates dependents and prevents unauthorized edits',function(){
    $patient=User::factory()->create();
    $other=Dependent::factory()->create();
    PatientProfile::factory()->create(['user_id'=>$patient->id]);
    $this->actingAs($patient);
    $data=['name'=>'Demo Child','birth_date'=>'2015-01-01','relationship'=>'child','authority'=>true];
    $this->postJson('/api/dependents',$data)->assertCreated();
    $this->putJson('/api/dependents/'.$other->id,$data)->assertNotFound();
    $this->getJson('/api/profile')->assertJsonCount(1,'dependents');
    $this->postJson('/api/encounters',['service'=>'telehealth','concern'=>'Synthetic','current_location'=>'Demo','dependent_id'=>$other->id])->assertUnprocessable();
});
it('creates encounter scoped assistance and exposes correct patient to assigned CSR',function(){
    $patient=User::factory()->create();
    PatientProfile::factory()->create(['user_id'=>$patient->id]);
    $dependent=Dependent::factory()->create(['user_id'=>$patient->id]);
    $coverage=Coverage::factory()->create(['user_id'=>$patient->id]);
    $this->actingAs($patient);
    $data=['service'=>'after_hours','concern'=>'Synthetic','current_location'=>'Demo','dependent_id'=>$dependent->id,'assistance_program'=>'aics'];
    $this->postJson('/api/encounters',$data+['coverage_id'=>$coverage->id])->assertUnprocessable();
    $response=$this->postJson('/api/encounters',$data)->assertCreated()->assertJsonPath('assistance_requests.0.status','pending_review');
    $this->postJson('/api/encounters',$data)->assertConflict();
    expect(AssistanceRequest::count())->toBe(1);
    $this->actingAs(User::factory()->csr()->onboarded()->create())->postJson('/api/csr/queue/'.$response->json('id').'/claim')->assertOk()->assertJsonPath('patient.name',$dependent->name)->assertJsonPath('patient.contact_name',$patient->name);
});
it('keeps member numbers hidden and ignores client verification status',function(){
    $patient=User::factory()->onboarded()->create();
    $this->actingAs($patient);
    $data=['payer'=>'hmo','provider_name'=>'Demo HMO','member_number'=>'DEMO-123','verification_status'=>'verified'];
    $response=$this->postJson('/api/coverage',$data)->assertCreated()->assertJsonPath('verification_status','unverified')->assertJsonMissingPath('member_number');
    $coverage=Coverage::findOrFail($response->json('id'));
    expect($coverage->getRawOriginal('member_number'))->not->toBe('DEMO-123');
    $this->actingAs(User::factory()->onboarded()->create())->putJson('/api/coverage/'.$coverage->id,$data)->assertNotFound();
});

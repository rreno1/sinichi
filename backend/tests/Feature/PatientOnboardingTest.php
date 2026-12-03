<?php
use App\Models\{User,Coverage};
it('requires complete onboarding and encrypts addresses',function(){
    $patient=User::factory()->create();
    $this->actingAs($patient);
    $data=['birth_date'=>'1990-01-01','phone'=>'00000000000','consent'=>true];
    $this->putJson('/api/profile',$data)->assertUnprocessable();
    $this->putJson('/api/profile',$data+['address'=>'Synthetic address'])->assertOk();
    expect($patient->patientProfile()->first()->getRawOriginal('address'))->not->toBe('Synthetic address');
});
it('only accepts PhilHealth and rejects duplicate memberships and self-verification',function(){
    $patient=User::factory()->onboarded()->create();
    $this->actingAs($patient);
    $data=['payer'=>'philhealth','member_number'=>'DEMO-123','verification_status'=>'verified'];
    $this->postJson('/api/coverage',array_replace($data,['payer'=>'hmo']))->assertUnprocessable();
    $response=$this->postJson('/api/coverage',$data)->assertCreated()->assertJsonPath('verification_status','unverified')->assertJsonMissingPath('member_number');
    $coverage=Coverage::findOrFail($response->json('id'));
    expect($coverage->getRawOriginal('member_number'))->not->toBe('DEMO-123');
    $this->postJson('/api/coverage',$data)->assertConflict();
    $this->actingAs(User::factory()->onboarded()->create())->putJson('/api/coverage/'.$coverage->id,$data)->assertNotFound();
});

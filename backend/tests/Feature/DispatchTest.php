<?php
use App\Models\{User,DoctorShift,DoctorAvailability,Encounter,Coverage};
use App\Services\DispatchService;
function availableDoctor():User{
    $doctor=User::factory()->doctor()->onboarded()->create();
    $shift=DoctorShift::factory()->create(['doctor_id'=>$doctor->id,'fee_centavos'=>12345]);
    DoctorAvailability::create(['doctor_id'=>$doctor->id,'credential_reviewed_at'=>now(),'reviewed_by'=>$shift->created_by,'online'=>true,'heartbeat_at'=>now()]);
    return $doctor;
}
function verifiedPatient():User{
    $user=User::factory()->onboarded()->create();
    $coverage=Coverage::factory()->create(['user_id'=>$user->id,'verification_status'=>'verified']);
    \App\Models\IdentityVerification::factory()->approved()->create(['user_id'=>$user->id,'coverage_id'=>$coverage->id]);
    \App\Models\PatientHealthProfile::factory()->create(['user_id'=>$user->id]);
    return $user;
}
function syntheticRequest(?User $user=null):array{return ['service'=>'telehealth','concern'=>'Synthetic concern','current_location'=>'Demo location','coverage_id'=>$user?->coverages()->first()?->id];}
it('rejects requests without free capacity and unauthorized coverage',function(){
    $patient=verifiedPatient();
    $other=Coverage::factory()->create();
    $this->actingAs($patient)->postJson('/api/encounters',array_replace(syntheticRequest($patient),['coverage_id'=>$other->id]))->assertUnprocessable();
    $this->postJson('/api/encounters',syntheticRequest($patient))->assertConflict();
    expect(Encounter::count())->toBe(0);
});
it('reserves only one patient per scheduled doctor and snapshots compensation',function(){
    $doctor=availableDoctor();
    $patient=verifiedPatient();
    $result=$this->actingAs($patient)->postJson('/api/encounters',syntheticRequest($patient))->assertCreated()->assertJsonPath('status','offered')->assertJsonMissingPath('doctor_fee_centavos');
    $id=$result->json('id');
    $this->postJson('/api/encounters',syntheticRequest($patient))->assertConflict();
    $otherPatient=verifiedPatient();
    $this->actingAs($otherPatient)->postJson('/api/encounters',syntheticRequest($otherPatient))->assertConflict();
    $this->actingAs(User::factory()->doctor()->onboarded()->create())->postJson('/api/doctor/offers/'.$id,['accept'=>true])->assertConflict();
    $this->actingAs($doctor)->postJson('/api/doctor/offers/'.$id,['accept'=>true])->assertOk()->assertJsonPath('status','reserved');
    expect(Encounter::findOrFail($id)->doctor_fee_centavos)->toBe(12345);
    $this->postJson('/api/doctor/offers/'.$id,['accept'=>true])->assertConflict();
    $this->actingAs($patient)->postJson('/api/encounters/'.$id.'/cancel')->assertOk();
    expect(Encounter::findOrFail($id)->status)->toBe('cancelled');
});
it('reassigns expired offers then expires an unconnected reservation after five minutes',function(){
    $first=availableDoctor();
    $second=availableDoctor();
    $patient=verifiedPatient();
    $id=$this->actingAs($patient)->postJson('/api/encounters',syntheticRequest($patient))->assertCreated()->json('id');
    $original=Encounter::findOrFail($id)->doctor_id;
    $this->travel(31)->seconds();
    app(DispatchService::class)->tick();
    $e=Encounter::findOrFail($id);
    expect($e->status)->toBe('offered')->and($e->doctor_id)->not->toBe($original);
    $doctor=User::findOrFail($e->doctor_id);
    $this->actingAs($doctor)->postJson('/api/doctor/offers/'.$id,['accept'=>true])->assertOk();
    $this->travel(5)->minutes();
    app(DispatchService::class)->tick();
    expect(Encounter::findOrFail($id)->status)->toBe('expired');
});
it('requires credential review and a scheduled shift to go online',function(){
    $doctor=User::factory()->doctor()->onboarded()->create();
    $admin=User::factory()->admin()->onboarded()->create();
    $this->actingAs($doctor)->putJson('/api/doctor/availability',['online'=>true])->assertForbidden();
    $this->actingAs($admin)->postJson('/api/admin/doctors/'.$doctor->id.'/verify',['confirmed'=>true])->assertOk();
    $this->actingAs($doctor)->putJson('/api/doctor/availability',['online'=>true])->assertConflict();
    DoctorShift::factory()->create(['doctor_id'=>$doctor->id,'created_by'=>$admin->id]);
    $this->putJson('/api/doctor/availability',['online'=>true])->assertOk()->assertJsonPath('online',true);
});

it('returns scoped lightweight care status without clinical data',function(){
    $patient=verifiedPatient();
    $other=verifiedPatient();
    $mine=Encounter::factory()->create(['user_id'=>$patient->id,'service'=>'telehealth','status'=>'completed']);
    $theirs=Encounter::factory()->create(['user_id'=>$other->id,'service'=>'telehealth','status'=>'completed']);
    $this->actingAs($patient)->getJson('/api/care-status')->assertOk()
        ->assertJsonCount(1,'encounters')->assertJsonPath('encounters.0.id',$mine->id)
        ->assertJsonMissingPath('encounters.0.concern')->assertJsonMissingPath('encounters.0.current_location');
    $this->actingAs(User::factory()->doctor()->onboarded()->create())->getJson('/api/care-status')->assertForbidden();
});

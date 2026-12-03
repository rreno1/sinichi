<?php
use App\Models\{User,DoctorShift,DoctorAvailability,Encounter,Coverage};
use App\Services\DispatchService;
function availableDoctor():User{
    $doctor=User::factory()->doctor()->onboarded()->create();
    $shift=DoctorShift::factory()->create(['doctor_id'=>$doctor->id,'fee_centavos'=>12345]);
    DoctorAvailability::create(['doctor_id'=>$doctor->id,'credential_reviewed_at'=>now(),'reviewed_by'=>$shift->created_by,'online'=>true,'heartbeat_at'=>now()]);
    return $doctor;
}
function syntheticRequest():array{return ['service'=>'telehealth','concern'=>'Synthetic concern','current_location'=>'Demo location'];}
it('rejects requests without free capacity and unauthorized coverage',function(){
    $patient=User::factory()->onboarded()->create();
    $other=Coverage::factory()->create();
    $this->actingAs($patient)->postJson('/api/encounters',syntheticRequest()+['coverage_id'=>$other->id])->assertUnprocessable();
    $this->postJson('/api/encounters',syntheticRequest())->assertConflict();
    expect(Encounter::count())->toBe(0);
});
it('reserves only one patient per scheduled doctor and snapshots compensation',function(){
    $doctor=availableDoctor();
    $patient=User::factory()->onboarded()->create();
    $result=$this->actingAs($patient)->postJson('/api/encounters',syntheticRequest())->assertCreated()->assertJsonPath('status','offered')->assertJsonMissingPath('doctor_fee_centavos');
    $id=$result->json('id');
    $this->postJson('/api/encounters',syntheticRequest())->assertConflict();
    $this->actingAs(User::factory()->onboarded()->create())->postJson('/api/encounters',syntheticRequest())->assertConflict();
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
    $patient=User::factory()->onboarded()->create();
    $id=$this->actingAs($patient)->postJson('/api/encounters',syntheticRequest())->assertCreated()->json('id');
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

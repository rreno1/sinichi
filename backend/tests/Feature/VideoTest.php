<?php
use App\Models\{User,Encounter,VideoRoom};
use Illuminate\Support\Facades\DB;
it('requires consent, assigned participants and scoped browser leases',function(){
    $p=verifiedPatient();$doctor=availableDoctor();
    $e=Encounter::factory()->create(['user_id'=>$p->id,'doctor_id'=>$doctor->id,'status'=>'reserved','connection_deadline'=>now()->addMinutes(5)]);
    $path='/api/video/'.$e->id;
    $pt=str_repeat('a',64);$dt=str_repeat('b',64);
    $this->withHeader('Referer','http://localhost:5173/')->withCredentials();
    $patientSession=str_repeat('p',40);$doctorSession=str_repeat('d',40);
    $cookie=config('session.cookie');
    $this->actingAs($p)->withCookie($cookie,$patientSession)->postJson($path.'/join',['token'=>$pt])->assertConflict();
    $this->postJson('/api/encounters/'.$e->id.'/consent',['accepted'=>true,'notice_version'=>'telehealth-demo-v1'])->assertOk();
    $this->actingAs(User::factory()->admin()->onboarded()->create())->postJson($path.'/join',['token'=>$dt])->assertForbidden();
    $this->actingAs(availableDoctor())->postJson($path.'/join',['token'=>$dt])->assertNotFound();
    $this->actingAs($p)->withCookie($cookie,$patientSession)->postJson($path.'/join',['token'=>$pt])->assertOk()->assertJsonPath('peer_ready',false);
    $this->postJson($path.'/join',['token'=>str_repeat('c',64)])->assertConflict();
    $this->actingAs($doctor)->withCookie($cookie,$doctorSession)->postJson($path.'/join',['token'=>$dt])->assertOk()->assertJsonPath('peer_ready',true);
    $this->postJson($path.'/sync',['token'=>$pt,'generation'=>1,'connected'=>false])->assertForbidden();
    $this->actingAs($p)->withCookie($cookie,$patientSession)->postJson($path.'/sync',['token'=>$pt,'generation'=>1,'connected'=>false,'sdp'=>"v=0\r\nsynthetic-offer"])->assertOk()->assertJsonPath('offer',null);
    expect(DB::table('video_rooms')->value('offer'))->not->toBe("v=0\r\nsynthetic-offer");
    $this->actingAs($doctor)->withCookie($cookie,$doctorSession)->postJson($path.'/sync',['token'=>$dt,'generation'=>1,'connected'=>false,'sdp'=>"v=0\r\nsynthetic-answer"])->assertOk()->assertJsonPath('offer',"v=0\r\nsynthetic-offer");
    $this->actingAs($p)->withCookie($cookie,$patientSession)->postJson($path.'/sync',['token'=>$pt,'generation'=>1,'connected'=>true])->assertOk()->assertJsonPath('answer',"v=0\r\nsynthetic-answer");
    $this->actingAs($doctor)->withCookie($cookie,$doctorSession)->postJson($path.'/sync',['token'=>$dt,'generation'=>1,'connected'=>true])->assertOk()->assertJsonPath('state','connected');
    expect($e->fresh()->status)->toBe('consulting');
    $this->postJson($path.'/complete',['confirmed'=>true])->assertConflict();
    $this->postJson($path.'/end',['token'=>$dt])->assertOk();
    $room=VideoRoom::firstOrFail();
    expect($room->offer)->toBeNull()->and($room->answer)->toBeNull()->and($room->doctor_lease)->toBeNull();
});
it('cleans expired reservations and signaling',function(){
    $p=verifiedPatient();$doctor=availableDoctor();
    $e=Encounter::factory()->create(['user_id'=>$p->id,'doctor_id'=>$doctor->id,'status'=>'reserved','connection_deadline'=>now()->addSeconds(10)]);
    $e->videoRoom()->create(['expires_at'=>now()->addHours(2),'offer'=>'v=0 synthetic']);
    $this->travel(11)->seconds();
    app(\App\Services\DispatchService::class)->tick();
    expect($e->fresh()->status)->toBe('expired');
    expect($e->videoRoom()->first()->state)->toBe('ended')->and($e->videoRoom()->first()->offer)->toBeNull();
});

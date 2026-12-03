<?php
use App\Models\{User,Encounter,SelfPayRate,DoctorEarning,ConsultationInvoice,DemoPayment,DemoRefund,DemoPayout,BillingRule,DemoCardAuthorization};
use App\Services\{DispatchService,FinancialService};

function reservedFinanceCase(bool $covered=false,int $amount=48000):array{
    $p=verifiedPatient();$d=availableDoctor();$shift=$d->doctorShifts()->firstOrFail();
    $rate=SelfPayRate::factory()->create(['amount_centavos'=>$amount]);
    $e=Encounter::factory()->create(['user_id'=>$p->id,'doctor_id'=>$d->id,'status'=>'reserved','connection_deadline'=>now()->addMinutes(5),'doctor_shift_id'=>$shift->id,'doctor_fee_centavos'=>17500,'coverage_id'=>$covered?$p->coverages()->first()->id:null,'self_pay_rate_id'=>$covered?null:$rate->id,'self_pay_centavos'=>$covered?null:$amount,'price_accepted_at'=>$covered?null:now()]);
    $e->consultationConsent()->create(['user_id'=>$p->id,'notice_version'=>'telehealth-demo-v1','accepted_at'=>now()]);
    return [$p,$d,$e];
}
function demoAuthorizeData(int $amount=48000):array{return ['expected_centavos'=>$amount,'network'=>'visa','accepted'=>true,'password'=>'password'];}
function finishDemoCare(Encounter $e,User $d):void{
    $e->forceFill(['status'=>'consulting'])->save();
    $e->clinicalNote()->create(['doctor_id'=>$d->id,'status'=>'attested','version'=>2,'attested_at'=>now()]);
    $e->videoRoom()->create(['state'=>'ended','end_reason'=>'participant_ended','connected_at'=>now()->subMinute(),'ended_at'=>now(),'expires_at'=>now()->addHour()]);
}
it('authorizes only supported cards before care and captures exactly once after completion',function(){
    [$p,$d,$e]=reservedFinanceCase();$path='/api/encounters/'.$e->id.'/demo-authorize';
    $this->withHeader('Referer','http://localhost:5173/')->actingAs(verifiedPatient())->postJson($path,demoAuthorizeData())->assertNotFound();
    $this->actingAs($p)->postJson($path,array_replace(demoAuthorizeData(),['network'=>'gcash']))->assertUnprocessable();
    $this->postJson($path,demoAuthorizeData(1))->assertConflict();
    $this->postJson($path,demoAuthorizeData())->assertOk()->assertJsonPath('invoice.status','demo_authorized')->assertJsonPath('video_ready',true);
    $this->postJson($path,demoAuthorizeData())->assertOk();
    expect(DemoCardAuthorization::count())->toBe(1)->and(DemoPayment::count())->toBe(0)->and(DoctorEarning::count())->toBe(0);
    finishDemoCare($e,$d);
    $this->actingAs($d)->postJson('/api/video/'.$e->id.'/complete',['confirmed'=>true])->assertOk();
    $e->refresh();$invoice=$e->invoice()->firstOrFail();$earning=$e->doctorEarning()->firstOrFail();
    expect($invoice->amount_centavos)->toBe(48000)->and($earning->amount_centavos)->toBe(17500);
    app(DispatchService::class)->transaction(fn()=>app(FinancialService::class)->onCompletion($e,$d->id));
    expect(ConsultationInvoice::count())->toBe(1)->and(DoctorEarning::count())->toBe(1)->and(DemoPayment::count())->toBe(1)->and(DemoCardAuthorization::first()->status)->toBe('captured');
    $this->getJson('/api/doctor/earnings')->assertJsonPath('total_centavos',17500);
    $this->actingAs(availableDoctor())->getJson('/api/doctor/earnings')->assertJsonPath('total_centavos',0);
    $admin=User::factory()->admin()->onboarded()->create();
    $refund='/api/admin/finance/encounters/'.$e->id.'/refund';$payout='/api/admin/finance/earnings/'.$earning->id.'/payout';
    $this->actingAs($p)->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertForbidden();
    $this->actingAs($admin)->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertOk()->assertJsonPath('invoice.status','demo_refunded');
    $this->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertOk();
    $this->postJson($payout,['password'=>'password','confirmed'=>true])->assertOk();
    $this->postJson($payout,['password'=>'password','confirmed'=>true])->assertOk();
    expect(DemoRefund::count())->toBe(1)->and(DemoPayout::count())->toBe(1)->and(DemoPayout::first()->amount_centavos)->toBe(17500);
});
it('releases authorization when a reserved encounter expires without creating earnings or capture',function(){
    [$p,$d,$e]=reservedFinanceCase();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',demoAuthorizeData())->assertOk();
    $this->travel(6)->minutes();app(DispatchService::class)->tick();
    expect($e->fresh()->status)->toBe('expired')->and(DemoCardAuthorization::first()->status)->toBe('released')->and(DemoPayment::count())->toBe(0)->and(DoctorEarning::count())->toBe(0);
});
it('releases authorization when a patient cancels',function(){
    [$p,$d,$e]=reservedFinanceCase();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',demoAuthorizeData())->assertOk();
    $this->postJson('/api/encounters/'.$e->id.'/cancel')->assertOk();
    expect(DemoCardAuthorization::first()->status)->toBe('released')->and(DemoPayment::count())->toBe(0);
});
it('finalizes covered charges before video and protects the invoice',function(){
    [$p,$d,$e]=reservedFinanceCase(true);
    $csr=User::factory()->csr()->onboarded()->create();$rule=BillingRule::factory()->create();
    $e->forceFill(['csr_id'=>$csr->id])->save();$path='/api/csr/billing/'.$e->id;
    $this->actingAs($csr)->putJson($path,['version'=>0,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>85000,'eligibility_reference'=>'DEMO','confirmed'=>true])->assertOk();
    $this->postJson($path.'/finalize',['version'=>1,'reconciled'=>true,'password'=>'password'])->assertOk()->assertJsonPath('invoice.amount_centavos',5000);
    $this->postJson($path.'/finalize',['version'=>1,'reconciled'=>true,'password'=>'password'])->assertOk();
    $this->putJson($path,['version'=>1,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>0,'eligibility_reference'=>'DEMO','confirmed'=>true])->assertConflict();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',demoAuthorizeData(5000)+['invoice_id'=>$e->invoice()->first()->id])->assertOk()->assertJsonPath('video_ready',true);
    expect(DemoPayment::count())->toBe(0);
});
it('allows a confirmed zero charge without a card and never captures a zero amount',function(){
    [$p,$d,$e]=reservedFinanceCase(false,0);
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',['expected_centavos'=>0,'accepted'=>true,'password'=>'password'])->assertOk()->assertJsonPath('video_ready',true)->assertJsonPath('invoice.status','no_charge');
    finishDemoCare($e,$d);
    $e->forceFill(['status'=>'completed'])->save();
    app(DispatchService::class)->transaction(fn()=>app(FinancialService::class)->onCompletion($e,$d->id));
    expect(DemoPayment::count())->toBe(0)->and(DemoCardAuthorization::count())->toBe(0)->and(DoctorEarning::count())->toBe(1);
});

it('releases a card and closes a connected room on doctor suspension',function(){
    [$p,$d,$e]=reservedFinanceCase();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',demoAuthorizeData())->assertOk();
    $e->forceFill(['status'=>'consulting'])->save();
    $e->videoRoom()->create(['state'=>'connected','connected_at'=>now(),'expires_at'=>now()->addHour(),'patient_heartbeat'=>now(),'doctor_heartbeat'=>now(),'offer'=>'v=0 demo','answer'=>'v=0 demo']);
    $this->actingAs(User::factory()->admin()->onboarded()->create())->patchJson('/api/admin/staff/'.$d->id.'/status',['status'=>'suspended'])->assertOk();
    $room=$e->videoRoom()->firstOrFail();
    expect($e->fresh()->status)->toBe('interrupted')->and($room->state)->toBe('ended')->and($room->offer)->toBeNull()->and($room->answer)->toBeNull();
    expect(DemoCardAuthorization::first()->status)->toBe('released')->and(DemoPayment::count())->toBe(0)->and(DoctorEarning::count())->toBe(0);
});
it('closes a room when its card authorization expires during consultation',function(){
    [$p,$d,$e]=reservedFinanceCase();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-authorize',demoAuthorizeData())->assertOk();
    $e->forceFill(['status'=>'consulting'])->save();
    $e->videoRoom()->create(['state'=>'connected','connected_at'=>now(),'expires_at'=>now()->addHour(),'patient_heartbeat'=>now(),'doctor_heartbeat'=>now()]);
    DemoCardAuthorization::firstOrFail()->update(['expires_at'=>now()->subSecond()]);
    app(DispatchService::class)->tick();
    expect($e->fresh()->status)->toBe('interrupted')->and($e->videoRoom()->firstOrFail()->state)->toBe('ended')->and(DemoCardAuthorization::first()->status)->toBe('released')->and(DemoPayment::count())->toBe(0);
});

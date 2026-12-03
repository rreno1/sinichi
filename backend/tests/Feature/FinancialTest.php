<?php
use App\Models\{User,Encounter,SelfPayRate,DoctorEarning,ConsultationInvoice,DemoPayment,DemoRefund,DemoPayout,BillingRule};
use App\Services\{DispatchService,FinancialService};

function completedFinanceCase(bool $covered=false):array{
    $p=verifiedPatient();$d=availableDoctor();$shift=$d->doctorShifts()->firstOrFail();
    $rate=SelfPayRate::factory()->create(['amount_centavos'=>48000]);
    $e=Encounter::factory()->create(['user_id'=>$p->id,'doctor_id'=>$d->id,'status'=>'consulting','doctor_shift_id'=>$shift->id,'doctor_fee_centavos'=>17500,'coverage_id'=>$covered?$p->coverages()->first()->id:null,'self_pay_rate_id'=>$covered?null:$rate->id,'self_pay_centavos'=>$covered?null:48000,'price_accepted_at'=>$covered?null:now()]);
    $e->consultationConsent()->create(['user_id'=>$p->id,'notice_version'=>'telehealth-demo-v1','accepted_at'=>now()]);
    $e->clinicalNote()->create(['doctor_id'=>$d->id,'status'=>'attested','version'=>2,'attested_at'=>now()]);
    $e->videoRoom()->create(['state'=>'ended','connected_at'=>now()->subMinutes(10),'ended_at'=>now(),'expires_at'=>now()->addHour()]);
    return [$p,$d,$e];
}
it('automatically snapshots one invoice and earning, with idempotent demo payment refund and payout',function(){
    [$p,$d,$e]=completedFinanceCase();
    $this->withHeader('Referer','http://localhost:5173/')->actingAs($d)->postJson('/api/video/'.$e->id.'/complete',['confirmed'=>true])->assertOk();
    $e->refresh();$invoice=$e->invoice()->firstOrFail();$earning=$e->doctorEarning()->firstOrFail();
    expect($invoice->amount_centavos)->toBe(48000)->and($earning->amount_centavos)->toBe(17500);
    app(DispatchService::class)->transaction(fn()=>app(FinancialService::class)->onCompletion($e,$d->id));
    expect(ConsultationInvoice::count())->toBe(1)->and(DoctorEarning::count())->toBe(1);
    $this->getJson('/api/doctor/earnings')->assertJsonPath('total_centavos',17500);
    $this->actingAs(availableDoctor())->getJson('/api/doctor/earnings')->assertJsonPath('total_centavos',0);
    $payment=['invoice_id'=>$invoice->id,'accepted'=>true,'password'=>'password','amount_centavos'=>1];
    $path='/api/encounters/'.$e->id.'/demo-payment';
    $this->actingAs(verifiedPatient())->postJson($path,$payment)->assertNotFound();
    $this->actingAs($p)->postJson($path,$payment)->assertOk()->assertJsonPath('invoice.status','demo_paid')->assertJsonPath('charge_collected',false);
    $this->postJson($path,$payment)->assertOk();
    expect(DemoPayment::count())->toBe(1)->and(DemoPayment::first()->amount_centavos)->toBe(48000);
    $admin=User::factory()->admin()->onboarded()->create();
    $refund='/api/admin/finance/encounters/'.$e->id.'/refund';$payout='/api/admin/finance/earnings/'.$earning->id.'/payout';
    $this->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertForbidden();
    $this->actingAs($admin)->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertOk()->assertJsonPath('invoice.status','demo_refunded');
    $this->postJson($refund,['password'=>'password','confirmed'=>true,'reason'=>'Demo'])->assertOk();
    $this->postJson($payout,['password'=>'password','confirmed'=>true])->assertOk();
    $this->postJson($payout,['password'=>'password','confirmed'=>true])->assertOk();
    expect(DemoRefund::count())->toBe(1)->and(DemoPayout::count())->toBe(1)->and(DemoPayout::first()->amount_centavos)->toBe(17500);
});
it('does not create invoices or earnings for a cancelled consultation',function(){
    [$p,$d,$e]=completedFinanceCase();$e->forceFill(['status'=>'cancelled'])->save();
    $this->actingAs($p)->postJson('/api/encounters/'.$e->id.'/demo-payment',['invoice_id'=>1,'accepted'=>true,'password'=>'password'])->assertNotFound();
    expect(ConsultationInvoice::count())->toBe(0)->and(DoctorEarning::count())->toBe(0);
});
it('finalizes covered invoices only after confirmed reconciliation and locks the draft',function(){
    [$p,$d,$e]=completedFinanceCase(true);
    $csr=User::factory()->csr()->onboarded()->create();$rule=BillingRule::factory()->create();
    $e->forceFill(['status'=>'completed','csr_id'=>$csr->id])->save();
    $path='/api/csr/billing/'.$e->id;
    $this->actingAs($csr)->putJson($path,['version'=>0,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>85000,'eligibility_reference'=>'DEMO','confirmed'=>true])->assertOk();
    $this->postJson($path.'/finalize',['version'=>1,'reconciled'=>true,'password'=>'password'])->assertOk()->assertJsonPath('invoice.amount_centavos',5000);
    $this->postJson($path.'/finalize',['version'=>1,'reconciled'=>true,'password'=>'password'])->assertOk();
    $this->putJson($path,['version'=>1,'eligibility'=>'confirmed','clinic_code'=>$rule->clinic_code,'prior_copay_centavos'=>0,'eligibility_reference'=>'DEMO','confirmed'=>true])->assertConflict();
    expect(ConsultationInvoice::count())->toBe(1);
});

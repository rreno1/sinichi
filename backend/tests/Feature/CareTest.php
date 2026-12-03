<?php
use App\Models\User;
use App\Models\Coverage;

it('requires authentication', function () {
    $this->getJson('/api/profile')->assertUnauthorized();
});
it('prevents patients from accessing staff queues', function () {
    $this->actingAs(User::factory()->create());
    $this->getJson('/api/csr/queue')->assertForbidden();
    $this->getJson('/api/billing/queue')->assertForbidden();
});
it('creates an encounter only after onboarding and rejects another patient coverage', function () {
    $other=User::factory()->create();
    $coverage=Coverage::create(['user_id'=>$other->id,'payer'=>'philhealth','member_number'=>'DEMO']);
    $this->actingAs(User::factory()->create());
    $data=['service'=>'telehealth','concern'=>'Synthetic test','current_location'=>'Synthetic location'];
    $this->postJson('/api/encounters',$data)->assertUnprocessable();
    $this->putJson('/api/profile',['birth_date'=>'1990-01-01','phone'=>'09000000000','address'=>'Synthetic address','consent'=>true])->assertOk();
    $this->postJson('/api/encounters',$data+['coverage_id'=>$coverage->id])->assertUnprocessable();
    $this->postJson('/api/encounters',$data)->assertCreated();
    $this->postJson('/api/encounters',$data)->assertConflict();
});

it('seeds demo roles and synthetic records idempotently', function () {
    config(['demo.password'=>'Synthetic-Test-Password-123']);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    expect(User::count())->toBe(5);
    expect(\App\Models\Encounter::count())->toBe(1);
    expect(\App\Models\PatientProfile::count())->toBe(1);
    expect(\App\Models\Coverage::count())->toBe(1);
});
it('restricts assigned encounter details to the assigned CSR', function () {
    $encounter=\App\Models\Encounter::factory()->create();
    $csr=User::factory()->csr()->onboarded()->create();
    $this->actingAs($csr)->postJson('/api/csr/queue/'.$encounter->id.'/claim')->assertOk();
    $this->getJson('/api/csr/queue/'.$encounter->id)->assertOk();
    $this->actingAs(User::factory()->csr()->onboarded()->create())->getJson('/api/csr/queue/'.$encounter->id)->assertNotFound();
});
it('does not permit public role escalation', function () {
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/register',['name'=>'Synthetic Patient','email'=>'new@sinichi.test','password'=>'Synthetic-Password-123','password_confirmation'=>'Synthetic-Password-123','role'=>'admin'])->assertCreated()->assertJsonPath('user.role','patient');
});

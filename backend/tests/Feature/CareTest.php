<?php
use App\Models\User;
use App\Models\Coverage;
use Laravel\Sanctum\Sanctum;

it('requires authentication', function () {
    $this->getJson('/api/profile')->assertUnauthorized();
});
it('prevents patients from accessing staff queues', function () {
    Sanctum::actingAs(User::factory()->create());
    $this->getJson('/api/csr/queue')->assertForbidden();
    $this->getJson('/api/billing/queue')->assertForbidden();
});
it('creates an encounter only after onboarding and rejects another patient coverage', function () {
    $other=User::factory()->create();
    $coverage=Coverage::create(['user_id'=>$other->id,'payer'=>'philhealth','member_number'=>'DEMO']);
    Sanctum::actingAs(User::factory()->create());
    $data=['service'=>'telehealth','concern'=>'Synthetic test'];
    $this->postJson('/api/encounters',$data)->assertUnprocessable();
    $this->putJson('/api/profile',['birth_date'=>'1990-01-01','phone'=>'09000000000','consent'=>true])->assertOk();
    $this->postJson('/api/encounters',$data+['coverage_id'=>$coverage->id])->assertUnprocessable();
    $this->postJson('/api/encounters',$data)->assertCreated();
    $this->postJson('/api/encounters',$data)->assertConflict();
});

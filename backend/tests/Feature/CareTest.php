<?php
use App\Models\{User,DoctorShift,Coverage};
it('requires authentication and restricts operational roles',function(){
    $this->getJson('/api/profile')->assertUnauthorized();
    $this->actingAs(User::factory()->onboarded()->create())->getJson('/api/csr/queue')->assertForbidden();
    $this->getJson('/api/doctor/availability')->assertForbidden();
    $this->getJson('/api/billing/queue')->assertNotFound();
});
it('seeds four demo roles idempotently with a synthetic shift',function(){
    config(['demo.password'=>'Synthetic-Test-Password-123']);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    expect(User::count())->toBe(4);
    expect(DoctorShift::count())->toBe(1);
    expect(Coverage::count())->toBe(1);
});
it('prevents public role escalation',function(){
    $this->withHeader('Referer','http://localhost:5173/')->postJson('/api/register',['name'=>'Synthetic Patient','email'=>'new@sinichi.test','password'=>'Synthetic-Password-123','password_confirmation'=>'Synthetic-Password-123','role'=>'admin'])->assertCreated()->assertJsonPath('user.role','patient');
});

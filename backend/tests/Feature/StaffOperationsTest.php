<?php

use App\AccountNotification;
use App\Models\StaffAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

function operationsStaff(bool $verification, bool $billing): User
{
    $user = User::factory()->create(['role' => 'staff']);
    DB::table('staff_accounts')->insert([
        'user_id' => $user->id, 'state' => 'active', 'verification' => $verification,
        'billing' => $billing, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $user;
}

it('keeps operations internal and separates staff permissions from administrator and clinical access', function () {
    $staff = operationsStaff(true, false);
    $this->actingAs($staff)->get('/staff/dashboard')->assertNotFound();
    config(['pilot.doctor_review' => true, 'pilot.consultation_rehearsal' => true]);
    $this->get('/staff/dashboard')->assertOk()->assertSee('Doctor verification')->assertDontSee('Open payment reconciliation');
    $this->get('/admin/doctors')->assertOk()->assertDontSee('Manage staff');
    $this->get('/admin/settlements')->assertNotFound();
    $this->get('/admin/staff')->assertForbidden();
    $this->post('/admin/staff', [])->assertForbidden();
    $this->get('/profile')->assertForbidden();
    $this->get('/consultations')->assertForbidden();
    $billing = operationsStaff(false, true);
    $this->actingAs($billing)->get('/staff/dashboard')->assertOk()->assertSee('No active verification tasks')->assertDontSee('Open verification queue');
    $this->get('/admin/settlements')->assertNotFound();
    $this->get('/admin/doctors')->assertForbidden();
    $this->post('/admin/doctor-invitations', [])->assertForbidden();
    $this->post('/admin/staff/'.$staff->id, [])->assertForbidden();
    $this->actingAs(User::factory()->create())->get('/staff/dashboard')->assertForbidden();
});

it('lets only an administrator invite staff and requires the emailed single-use setup code', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    $admin = User::factory()->create(['role' => 'admin']);
    $payload = ['name' => 'Fictional Operations', 'email' => 'operations@example.test', 'verification' => '1', 'billing' => '1', 'password' => 'password'];
    $this->actingAs($admin)->get('/admin/staff')->assertOk();
    $this->post('/admin/staff', $payload)->assertRedirect('/admin/staff');
    $staff = User::where('email', $payload['email'])->sole();
    expect($staff->role)->toBe('staff');
    expect($staff->email_verified_at)->toBeNull();
    $code = str_replace('Your single-use setup code is: ', '', Notification::sent($staff, AccountNotification::class)->sole()->toMail($staff)->introLines[1]);
    $this->assertDatabaseHas('staff_accounts', ['user_id' => $staff->id, 'state' => 'pending', 'setup_digest' => hash('sha256', $code)]);
    $this->assertDatabaseHas('staff_access_events', ['staff_id' => $staff->id, 'actor_id' => $admin->id, 'action' => 'invited']);
    $this->post('/logout');
    $password = 'Fictional operations phrase 123';
    $this->from('/staff/setup')->post('/staff/setup', [
        'email' => $staff->email, 'setup_code' => str_repeat('x', 64),
        'password' => $password, 'password_confirmation' => $password,
    ])->assertSessionHasErrors('email')->assertSessionMissing('_old_input.setup_code');
    $this->post('/staff/setup', [
        'email' => $staff->email, 'setup_code' => $code,
        'password' => $password, 'password_confirmation' => $password,
    ])->assertRedirect('/staff/login');
    $this->assertDatabaseHas('staff_accounts', ['user_id' => $staff->id, 'state' => 'active', 'setup_digest' => null]);
    $this->post('/staff/setup', [
        'email' => $staff->email, 'setup_code' => $code,
        'password' => $password, 'password_confirmation' => $password,
    ])->assertSessionHasErrors('email');
    $this->post('/staff/login', ['email' => $staff->email, 'password' => $password])->assertRedirect('/staff/dashboard');
    $this->get('/staff/dashboard')->assertOk();
    $this->post('/logout')->assertRedirect('/login');
    $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/doctors');
    $this->post('/admin/staff/'.$staff->id, [
        'enabled' => '0', 'password' => 'password',
    ])->assertRedirect('/admin/staff');
    $this->assertDatabaseHas('staff_access_events', ['staff_id' => $staff->id, 'actor_id' => $admin->id, 'state' => 'disabled']);
    $this->post('/logout')->assertRedirect('/login');
    $this->from('/staff/login')->post('/staff/login', ['email' => $staff->email, 'password' => $password])->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->actingAs($staff->fresh())->get('/staff/dashboard')->assertForbidden();
    $this->get('/admin/doctors')->assertForbidden();
    expect(StaffAccount::allows($staff->fresh(), 'billing'))->toBeFalse();
});

it('allows authorized verification staff to use the existing audited review workflow', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    $doctor = credentialApplicant();
    $this->actingAs($doctor)->post('/doctor/credentials', credentialPayload())->assertRedirect('/doctor/dashboard');
    $document = DB::table('doctor_credentials')->where('user_id', $doctor->id)->first();
    $staff = operationsStaff(true, true);
    $this->actingAs($staff)->get('/admin/doctors/'.$doctor->id)->assertOk();
    $this->get('/admin/doctors/'.$doctor->id.'/evidence/'.$document->id)->assertOk();
    $this->assertDatabaseHas('doctor_review_access', ['reviewer_id' => $staff->id, 'doctor_id' => $doctor->id, 'credential_id' => $document->id]);
    $data = ['decision' => 'approved', 'password' => 'password', 'license_checked' => '1', 'identity_checked' => '1', 'documents_checked' => '1'];
    $this->post('/admin/doctors/'.$doctor->id.'/decision', $data)->assertRedirect('/admin/doctors/'.$doctor->id);
    $this->assertDatabaseHas('doctor_application_decisions', ['user_id' => $doctor->id, 'reviewer_id' => $staff->id, 'decision' => 'approved']);
    $this->from('/admin/doctors/'.$doctor->id)->post('/admin/doctors/'.$doctor->id.'/decision', $data)->assertSessionHasErrors('decision');
    $this->assertDatabaseCount('doctor_application_decisions', 1);
    $this->post('/admin/doctor-invitations', ['email' => 'fictional-invite@example.test', 'password' => 'password'])->assertOk();
    $this->assertDatabaseHas('doctor_invitations', ['issued_by' => $staff->id, 'email' => 'fictional-invite@example.test']);
});

it('rejects expired or replaced setup codes and does not convert existing patient accounts', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    $admin = User::factory()->create(['role' => 'admin']);
    $patient = User::factory()->create();
    expect(StaffAccount::invite($admin, 'Fictional', $patient->email, true, false))->toBeFalse();
    expect(StaffAccount::invite($admin, 'Fictional', 'second@example.test', true, false))->toBeTrue();
    $staff = User::where('email', 'second@example.test')->sole();
    $first = str_replace('Your single-use setup code is: ', '', Notification::sent($staff, AccountNotification::class)->last()->toMail($staff)->introLines[1]);
    expect(StaffAccount::invite($admin, 'Fictional', $staff->email, false, true))->toBeTrue();
    $second = str_replace('Your single-use setup code is: ', '', Notification::sent($staff, AccountNotification::class)->last()->toMail($staff)->introLines[1]);
    expect(StaffAccount::activate($staff->email, $first, 'Fictional password 123'))->toBeFalse();
    DB::table('staff_accounts')->where('user_id', $staff->id)->update(['setup_expires_at' => now()->subMinute()]);
    expect(StaffAccount::activate($staff->email, $second, 'Fictional password 123'))->toBeFalse();
    expect($patient->fresh()->role)->toBe('patient');
});

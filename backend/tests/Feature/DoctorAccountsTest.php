<?php

use App\AccountNotification;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

function doctorInvite(string $email = 'doctor@example.test', bool $expired = false): string
{
    $code = Str::random(64);
    DB::table('doctor_invitations')->insert([
        'digest' => hash('sha256', $code),
        'email' => $email,
        'expires_at' => $expired ? now()->subMinute() : now()->addDay(),
        'created_at' => now(),
    ]);

    return $code;
}

function doctorForm(string $invitation): array
{
    return [
        'invitation_token' => $invitation,
        'name' => 'Test Physician',
        'email' => 'doctor@example.test',
        'password' => 'Doctor passphrase 456!',
        'password_confirmation' => 'Doctor passphrase 456!',
        'role' => 'admin',
    ];
}

it('requires a valid invitation and keeps the invitation out of flashed input', function () {
    Notification::fake();
    $this->from('/doctor/register')->post('/doctor/register', doctorForm(Str::random(64)))
        ->assertSessionHasErrors('invitation_token')->assertSessionMissing('_old_input.invitation_token');
    $this->from('/doctor/register')->post('/doctor/register', doctorForm(doctorInvite(expired: true)))
        ->assertSessionHasErrors('invitation_token');
    $this->from('/doctor/register')->post('/doctor/register', doctorForm(doctorInvite('other@example.test')))
        ->assertSessionHasErrors('invitation_token');
    Notification::assertNothingSent();
    $this->assertDatabaseCount('users', 0);
});

it('creates an isolated doctor account only after mailbox verification and consumes the invitation', function () {
    Notification::fake();
    $invitation = doctorInvite();
    $this->post('/doctor/register', doctorForm($invitation))->assertRedirect('/doctor/verify-email');
    $this->assertDatabaseCount('users', 0);
    $code = str_replace(['Your verification code is **', '**.'], '', Notification::sent(new AnonymousNotifiable, AccountNotification::class)->sole()->toMail(new AnonymousNotifiable)->introLines[0]);
    $this->get('/doctor/verify-email')->assertOk()->assertSee('Verification code');
    $this->withSession(['patient_registration' => session('doctor_registration')])
        ->from('/verify-email')->post('/verify-email', ['code' => $code])->assertRedirect('/register')->assertSessionHasErrors('email');
    $this->post('/doctor/verify-email', ['code' => $code])->assertRedirect('/doctor/login');
    $doctor = User::where('email', 'doctor@example.test')->sole();
    expect($doctor->role)->toBe('doctor');
    $this->assertDatabaseHas('doctor_applications', ['user_id' => $doctor->id, 'status' => 'credentials_required']);
    expect(DB::table('doctor_invitations')->where('digest', hash('sha256', $invitation))->value('consumed_at'))->not->toBeNull();
    $this->assertGuest();
    $this->from('/doctor/register')->post('/doctor/register', doctorForm($invitation))->assertSessionHasErrors('invitation_token');

    $login = ['email' => $doctor->email, 'password' => 'Doctor passphrase 456!'];
    $this->from('/login')->post('/login', $login)->assertSessionHasErrors('email');
    $this->assertGuest();
    $this->post('/doctor/login', $login)->assertRedirect('/doctor/dashboard');
    $this->get('/doctor/dashboard')->assertOk()->assertSee('Professional verification required')->assertSee('Start Consulting');
    $this->get('/dashboard')->assertForbidden();
    $this->get('/profile')->assertForbidden();
});

it('rejects an invitation that expires before verification', function () {
    Notification::fake();
    $invitation = doctorInvite();
    $this->post('/doctor/register', doctorForm($invitation))->assertRedirect('/doctor/verify-email');
    $code = str_replace(['Your verification code is **', '**.'], '', Notification::sent(new AnonymousNotifiable, AccountNotification::class)->sole()->toMail(new AnonymousNotifiable)->introLines[0]);
    DB::table('doctor_invitations')->where('digest', hash('sha256', $invitation))->update(['expires_at' => now()->subMinute()]);
    $this->from('/doctor/verify-email')->post('/doctor/verify-email', ['code' => $code])->assertRedirect('/doctor/register')->assertSessionHasErrors('email');
    $this->assertDatabaseCount('users', 0);
});

it('denies patients access to the doctor workspace', function () {
    $patient = User::factory()->create();
    $this->actingAs($patient)->get('/doctor/dashboard')->assertForbidden();
});

it('rejects an invitation for an address that now belongs to an account', function () {
    Notification::fake();
    $invitation = doctorInvite();
    User::factory()->create(['email' => 'doctor@example.test']);
    $this->from('/doctor/register')->post('/doctor/register', doctorForm($invitation))
        ->assertRedirect('/doctor/register')->assertSessionHasErrors('email')
        ->assertSessionMissing('doctor_registration');
    Notification::assertNothingSent();
    $this->assertDatabaseCount('pending_patient_registrations', 0);
});

it('clears the previous doctor verification flow when a new invitation is invalid', function () {
    Notification::fake();
    $this->post('/doctor/register', doctorForm(doctorInvite()))->assertRedirect('/doctor/verify-email');
    $code = str_replace(['Your verification code is **', '**.'], '', Notification::sent(new AnonymousNotifiable, AccountNotification::class)->sole()->toMail(new AnonymousNotifiable)->introLines[0]);

    $this->from('/doctor/register')->post('/doctor/register', doctorForm(Str::random(64)))
        ->assertRedirect('/doctor/register')->assertSessionHasErrors('invitation_token')
        ->assertSessionMissing('doctor_registration');
    $this->get('/doctor/verify-email')->assertRedirect('/doctor/register');
    $this->post('/doctor/verify-email', ['code' => $code])->assertRedirect('/doctor/register');
    $this->assertDatabaseCount('users', 0);
    Notification::assertSentOnDemandTimes(AccountNotification::class, 1);
});

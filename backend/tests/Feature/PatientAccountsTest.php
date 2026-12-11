<?php

use App\AccountNotification;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

function patientForm(array $overrides = []): array
{
    return array_replace([
        'name' => 'A Patient',
        'email' => 'PATIENT@example.test',
        'password' => 'Account passphrase 456!',
        'password_confirmation' => 'Account passphrase 456!',
    ], $overrides);
}

function registrationCode(): string
{
    return str_replace(['Your verification code is **', '**.'], '', Notification::sent(new AnonymousNotifiable, AccountNotification::class)->last()->toMail(new AnonymousNotifiable)->introLines[0]);
}

it('does not create a patient until the mailbox code is confirmed, then signs in only the newly verified patient', function () {
    Notification::fake();
    $data = patientForm(['role' => 'admin']);
    $this->post('/register', $data)->assertRedirect('/verify-email');
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
    $this->get('/verify-email')->assertOk()->assertSee('Verification code');
    Notification::assertSentOnDemand(AccountNotification::class, function ($notification, $channels, $recipient) {
        return $recipient->routes['mail'] === 'patient@example.test';
    });

    $code = registrationCode();
    $pending = DB::table('pending_patient_registrations')->sole();
    expect($pending->code_digest)->not->toBe($code);
    expect($pending->password_hash)->not->toBe($data['password']);
    $this->post('/verify-email', ['code' => $code])->assertRedirect('/onboarding');
    $this->assertAuthenticatedAs(User::where('email', 'patient@example.test')->sole());
    $this->assertDatabaseHas('users', ['email' => 'patient@example.test', 'role' => 'patient']);
    $this->assertDatabaseCount('pending_patient_registrations', 0);
    $this->post('/logout')->assertRedirect('/login');
    $this->post('/verify-email', ['code' => $code])->assertRedirect('/register');

    $this->post('/login', ['email' => $data['email'], 'password' => $data['password']])->assertRedirect('/onboarding');
    $this->get('/onboarding')->assertOk()->assertSee('About you')
        ->assertHeader('Cache-Control', 'no-store, private')->assertHeader('Referrer-Policy', 'no-referrer');
    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
    $this->get('/onboarding')->assertRedirect('/login');
});

it('binds the verification code to the initiating browser session', function () {
    Notification::fake();
    $this->post('/register', patientForm());
    $code = registrationCode();
    $this->withSession(['patient_registration' => Str::random(64)]);
    $this->from('/verify-email')->post('/verify-email', ['code' => $code])
        ->assertRedirect('/register')->assertSessionHasErrors('email');
    $this->assertDatabaseCount('users', 0);
});

it('does not accept an expired verification code', function () {
    Notification::fake();
    $this->post('/register', patientForm());
    $code = registrationCode();
    $this->travel(11)->minutes();
    $this->from('/verify-email')->post('/verify-email', ['code' => $code])
        ->assertRedirect('/register')->assertSessionHasErrors('email');
    $this->assertDatabaseCount('users', 0);
});

it('limits guesses and enforces the resend cooldown', function () {
    Notification::fake();
    $this->post('/register', patientForm());
    $code = registrationCode();
    $this->post('/verify-email/resend')->assertRedirect('/verify-email');
    Notification::assertSentOnDemandTimes(AccountNotification::class, 1);

    $wrong = $code === '000000' ? '111111' : '000000';
    foreach (range(1, 5) as $attempt) {
        $this->from('/verify-email')->post('/verify-email', ['code' => $wrong])->assertSessionHasErrors('code');
    }
    $this->from('/verify-email')->post('/verify-email', ['code' => $code])->assertSessionHasErrors('code');
    $this->assertDatabaseCount('users', 0);

    $this->travel(61)->seconds();
    $this->post('/verify-email/resend')->assertRedirect('/verify-email');
    Notification::assertSentOnDemandTimes(AccountNotification::class, 2);
    $this->post('/verify-email', ['code' => registrationCode()])->assertRedirect('/onboarding');
});

it('rejects an existing email before verification without replacing the account', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'patient@example.test']);
    $this->from('/register')->post('/register', patientForm())->assertRedirect('/register')
        ->assertSessionHasErrors('email')->assertSessionMissing('patient_registration');
    $this->get('/verify-email')->assertRedirect('/register');
    Notification::assertNothingSent();
    $this->assertDatabaseCount('pending_patient_registrations', 0);
    expect($user->fresh()->password)->toBe($user->password);
});

it('blocks unverified patients and non-patients from the patient sign-in and workspace', function () {
    $pending = User::factory()->unverified()->create();
    $staff = User::factory()->create(['role' => 'admin']);
    foreach ([$pending, $staff] as $user) {
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    $this->actingAs($staff)->get('/onboarding')->assertForbidden();
    $this->actingAs($pending)->get('/onboarding')->assertForbidden();
});

it('resets passwords with a single-use message and revokes database sessions', function () {
    Notification::fake();
    $user = User::factory()->create(['email' => 'patient@example.test']);
    $this->from('/forgot-password')->post('/forgot-password', ['email' => 'missing@example.test'])->assertRedirect('/forgot-password')
        ->assertSessionHas('status', 'If an account can be recovered, a reset link will arrive by email.');
    $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password')
        ->assertSessionHas('status', 'If an account can be recovered, a reset link will arrive by email.');
    $token = basename(parse_url(Notification::sent($user, AccountNotification::class)->sole()->toMail($user)->actionUrl, PHP_URL_PATH));
    $this->get('/reset-password/'.$token.'?email='.$user->email)->assertOk()->assertSee('Choose a new password');

    config(['session.driver' => 'database']);
    DB::table('sessions')->insert(['id' => 'old-user-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    $data = patientForm(['token' => $token, 'email' => $user->email]);
    $this->post('/reset-password', $data)->assertRedirect('/login');
    expect(Hash::check($data['password'], $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('sessions', ['id' => 'old-user-session']);
    config(['session.driver' => 'array']);
    $this->from('/forgot-password')->post('/reset-password', $data)->assertSessionHasErrors('email');
});

it('keeps passwords and failed verification codes out of flashed form input', function () {
    $this->from('/register')->post('/register', patientForm(['password_confirmation' => 'wrong']))
        ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
    Notification::fake();
    $this->post('/register', patientForm());
    $this->from('/verify-email')->post('/verify-email', ['code' => 'bad'])
        ->assertSessionHasErrors('code')->assertSessionMissing('_old_input.code');
});

it('rejects exhausted registration send limits without entering verification', function () {
    Notification::fake();
    $key = 'patient-registration:'.hash('sha256', 'patient@example.test');
    for ($attempt = 0; $attempt < 5; $attempt++) {
        RateLimiter::hit($key, 3600);
    }
    $this->from('/register')->post('/register', patientForm())->assertRedirect('/register')
        ->assertSessionHasErrors('email')->assertSessionMissing('patient_registration');
    $this->assertDatabaseCount('pending_patient_registrations', 0);
    Notification::assertNothingSent();
});

it('rejects resend after another registration creates the account', function () {
    Notification::fake();
    $this->post('/register', patientForm())->assertRedirect('/verify-email');
    User::factory()->create(['email' => 'patient@example.test']);
    $this->travel(61)->seconds();
    $this->post('/verify-email/resend')->assertRedirect('/register')
        ->assertSessionHasErrors('email')->assertSessionMissing('patient_registration');
    Notification::assertSentOnDemandTimes(AccountNotification::class, 1);
    $this->assertDatabaseCount('users', 1);
});

it('renders validation errors instead of crashing on array-shaped account inputs', function () {
    Notification::fake();
    $this->from('/register')->post('/register', patientForm(['email' => ['invalid'], 'name' => ['invalid']]))
        ->assertRedirect('/register')->assertSessionHasErrors(['email', 'name']);
    $this->get('/register')->assertOk();
    $this->from('/login')->post('/login', ['email' => ['invalid'], 'password' => 'a safe test password'])
        ->assertRedirect('/login')->assertSessionHasErrors('email');
    $this->get('/login')->assertOk();
    $this->from('/forgot-password')->post('/forgot-password', ['email' => ['invalid']])
        ->assertRedirect('/forgot-password')->assertSessionHasErrors('email');
    $this->get('/forgot-password')->assertOk();
    $this->from('/reset-password/test-token')->post('/reset-password', patientForm(['token' => 'test-token', 'email' => ['invalid']]))
        ->assertRedirect('/reset-password/test-token')->assertSessionHasErrors('email');
    $this->get('/reset-password/test-token')->assertOk();
    Notification::assertNothingSent();
    $this->assertDatabaseCount('users', 0);
});

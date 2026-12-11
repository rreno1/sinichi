<?php

use App\AccountNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

it('keeps email recovery role scoped and single use for doctors and staff', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    foreach (['doctor', 'staff'] as $role) {
        $user = User::factory()->create(['role' => $role]);
        if ($role === 'staff') {
            DB::table('staff_accounts')->insert([
                'user_id' => $user->id, 'state' => 'active', 'verification' => true,
                'billing' => false, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $prefix = '/'.$role;
        $this->get($prefix.'/forgot-password')->assertOk();
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])->assertRedirect('/forgot-password');
        Notification::assertNotSentTo($user, AccountNotification::class);
        $this->from($prefix.'/forgot-password')->post($prefix.'/forgot-password', ['email' => $user->email])->assertRedirect($prefix.'/forgot-password');
        $token = basename(parse_url(Notification::sent($user, AccountNotification::class)->sole()->toMail($user)->actionUrl, PHP_URL_PATH));
        $this->get($prefix.'/reset-password/'.$token.'?email='.$user->email)->assertOk();
        $password = 'New fictional password 123';
        $payload = ['email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password];
        $this->from('/forgot-password')->post('/reset-password', $payload)->assertSessionHasErrors('email');
        $this->post($prefix.'/reset-password', $payload)->assertRedirect($prefix.'/login');
        expect(Hash::check($password, $user->fresh()->password))->toBeTrue();
        $this->from($prefix.'/forgot-password')->post($prefix.'/reset-password', $payload)->assertSessionHasErrors('email');
        $this->post($prefix.'/login', ['email' => $user->email, 'password' => $password])->assertRedirect($prefix.'/dashboard');
        $this->post('/logout')->assertRedirect('/login');
    }
});

it('does not recover disabled staff or unverified doctors', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    $staff = User::factory()->create(['role' => 'staff']);
    DB::table('staff_accounts')->insert([
        'user_id' => $staff->id, 'state' => 'disabled', 'verification' => true,
        'billing' => false, 'created_at' => now(), 'updated_at' => now(),
    ]);
    $doctor = User::factory()->unverified()->create(['role' => 'doctor']);
    foreach ([$staff, $doctor] as $user) {
        $path = '/'.$user->role.'/forgot-password';
        $this->from($path)->post($path, ['email' => $user->email])->assertRedirect($path);
    }
    Notification::assertNothingSent();
});

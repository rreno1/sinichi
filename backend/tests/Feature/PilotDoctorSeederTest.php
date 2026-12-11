<?php

use App\Models\User;
use Database\Seeders\PilotDoctorSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds a fictional doctor for sign-in without granting clinical approval', function () {
    $password = 'Fictional seeder passphrase 45';

    $this->artisan('db:seed', ['--class' => PilotDoctorSeeder::class])
        ->expectsQuestion('Demo doctor password', $password)
        ->assertSuccessful();

    $doctor = User::query()->where('email', 'doctor@agac.test')->firstOrFail();
    expect($doctor->role)->toBe('doctor')
        ->and(Hash::check($password, $doctor->password))->toBeTrue();
    $this->assertDatabaseHas('doctor_applications', [
        'user_id' => $doctor->id,
        'status' => 'credentials_required',
    ]);
    $this->post(route('doctor.login'), ['email' => $doctor->email, 'password' => $password])
        ->assertRedirect(route('doctor.dashboard'));
    $this->assertAuthenticatedAs($doctor);
});

it('does not overwrite an existing account', function () {
    $original = User::factory()->create(['email' => 'doctor@agac.test']);

    expect(fn () => app(PilotDoctorSeeder::class)->run())->toThrow(RuntimeException::class, 'already exists');

    expect($original->fresh()->role)->toBe('patient');
    $this->assertDatabaseCount('doctor_applications', 0);
});

it('fails closed outside the approved production pilot', function () {
    app()->instance('env', 'production');

    expect(fn () => app(PilotDoctorSeeder::class)->run())->toThrow(RuntimeException::class, 'exact demo address allowlisted');

    $this->assertDatabaseMissing('users', ['email' => 'doctor@agac.test']);
});

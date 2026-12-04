<?php

// Loopback-only browser harness, never a public route or production seeder.
use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local') || config('app.url') !== 'http://127.0.0.1:8194'
    || config('database.default') !== 'sqlite' || ! str_ends_with((string) config('database.connections.sqlite.database'), '/browser.sqlite')) {
    throw new RuntimeException('Browser fixture environment required.');
}
$patient = User::factory()->create(['name' => 'Fictional Patient', 'email' => 'ui-patient@example.test', 'password' => Hash::make('Fictional test phrase 123')]);
PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
$doctor = User::factory()->create(['name' => 'Fictional Doctor', 'email' => 'ui-doctor@example.test', 'role' => 'doctor', 'password' => Hash::make('Fictional test phrase 123')]);
DB::table('doctor_applications')->insert([
    'user_id' => $doctor->id, 'status' => 'approved', 'onboarded_at' => now(),
    'license_expires_on' => now()->addYear()->toDateString(), 'created_at' => now(), 'updated_at' => now(),
]);

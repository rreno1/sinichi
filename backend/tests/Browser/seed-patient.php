<?php

declare(strict_types=1);

// Disposable browser fixture only. Never callable through the application.
require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$database = config('database.default');
$testMysql = $database === 'mysql'
    && config('database.connections.mysql.database') === 'sinichi_test'
    && in_array(config('database.connections.mysql.host'), ['localhost', '127.0.0.1'], true)
    && ! config('database.connections.mysql.url');
$testSqlite = $database === 'sqlite'
    && config('database.connections.sqlite.database') === sys_get_temp_dir().'/sinichi_browser_test.sqlite'
    && ! config('database.connections.sqlite.url');
$password = config('demo.password');

if (! $app->environment(['local', 'testing']) || (! $testMysql && ! $testSqlite)
    || ! is_string($password) || strlen($password) < 12) {
    throw new RuntimeException('Patient browser fixture requires an isolated test database and a synthetic password.');
}

// Independent of the unverified account registered through the browser.
// The factory provides a verified email but intentionally no patient records.
App\Models\User::factory()->patient()->create([
    'name' => 'Synthetic Onboarding Patient',
    'email' => 'browser-onboarding@sinichi.test',
    'password' => $password,
]);

// Independent verified account for post-verification staff onboarding.
App\Models\User::factory()->csr()->create([
    'name' => 'Synthetic CSR Onboarding',
    'email' => 'browser-csr-onboarding@sinichi.test',
    'password' => $password,
]);

// Distinct fictional shapes exercise image decoding, not identity matching.
function fixtureJpeg(string $label, int $red, int $blue): string
{
    $image = imagecreatetruecolor(320, 240);
    imagefill($image, 0, 0, imagecolorallocate($image, $red, 70, $blue));
    imagestring($image, 5, 20, 100, $label, imagecolorallocate($image, 255, 255, 255));

    ob_start();
    try {
        if (! imagejpeg($image)) {
            throw new RuntimeException('Could not render synthetic evidence fixture.');
        }
        return base64_encode(ob_get_contents());
    } finally {
        ob_end_clean();
    }
}

$pending = App\Models\User::factory()->patient()->onboarded()->create([
    'name' => 'Synthetic Evidence Patient',
    'email' => 'browser-evidence@sinichi.test',
    'password' => $password,
]);
App\Models\PatientHealthProfile::factory()->create(['user_id' => $pending->id]);
$verification = App\Models\IdentityVerification::factory()->create([
    'user_id' => $pending->id,
    'coverage_id' => null,
    'id_type' => 'national_id',
]);
$verification->evidence()->create([
    'card' => fixtureJpeg('SYNTHETIC CARD FIXTURE', 180, 50),
    'selfie' => fixtureJpeg('SYNTHETIC SELFIE FIXTURE', 30, 160),
]);

// Two synthetic clinic choices catch a UI that silently defaults to the first.
$billingPatient = App\Models\User::factory()->patient()->onboarded()->create([
    'name' => 'Synthetic Billing Patient',
    'email' => 'browser-billing@sinichi.test',
    'password' => $password,
]);
$coverage = App\Models\Coverage::factory()->create([
    'user_id' => $billingPatient->id,
    'verification_status' => 'verified',
]);
App\Models\IdentityVerification::factory()->approved()->create([
    'user_id' => $billingPatient->id,
    'coverage_id' => $coverage->id,
]);
$admin = App\Models\User::where('email', 'admin@sinichi.test')->firstOrFail();
App\Models\BillingRule::factory()->create([
    'clinic_code' => 'BROWSER-OTHER-CLINIC',
    'clinic_name' => 'A Synthetic Clinic',
    'created_by' => $admin->id,
]);
App\Models\BillingRule::factory()->create([
    'clinic_code' => 'BROWSER-SELECTED-CLINIC',
    'clinic_name' => 'Z Synthetic Clinic',
    'created_by' => $admin->id,
]);
$doctor = App\Models\User::where('email', 'doctor@sinichi.test')->firstOrFail();
App\Models\Encounter::factory()->create([
    'user_id' => $billingPatient->id,
    'coverage_id' => $coverage->id,
    'status' => 'reserved',
    'doctor_id' => $doctor->id,
    'connection_deadline' => now()->addMinutes(30),
]);

// Pre-existing ledger simulation for reviewing refund/payout controls, not for transferring funds.
$completed = App\Models\Encounter::factory()->create([
    'user_id' => $billingPatient->id,
    'doctor_id' => $doctor->id,
    'status' => 'completed',
    'billing_status' => 'finalized',
]);
$invoice = $completed->invoice()->create([
    'basis' => 'self_pay',
    'amount_centavos' => 25000,
    'currency' => 'PHP',
    'finalized_at' => now(),
    'finalized_by' => $admin->id,
]);
$invoice->payment()->create([
    'reference' => (string) Illuminate\Support\Str::uuid(),
    'amount_centavos' => 25000,
    'accepted_at' => now(),
    'simulated_at' => now(),
]);
$completed->doctorEarning()->create([
    'doctor_id' => $doctor->id,
    'doctor_shift_id' => $doctor->doctorShifts()->firstOrFail()->id,
    'amount_centavos' => 17500,
    'earned_at' => now(),
]);

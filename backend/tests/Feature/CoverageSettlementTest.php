<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\SettlementReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('offers optional coverage preferences only in the enabled rehearsal and never applies a discount', function () {
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $this->actingAs($patient)->get('/coverage')->assertNotFound();
    config(['pilot.coverage_preferences' => true, 'pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
    $this->get('/dashboard')->assertRedirect('/coverage');
    $this->get('/coverage')->assertOk()->assertSee('Coverage is not yet available');
    $this->post('/coverage', ['interested' => '1'])->assertRedirect('/dashboard');
    $this->assertDatabaseHas('patient_coverage_preferences', ['user_id' => $patient->id, 'interested' => true]);
    $this->get('/dashboard')->assertOk();
    $id = app(ConsultationWorkflow::class)->request($patient, 'Fictional concern');
    $this->assertDatabaseHas('consultations', ['id' => $id, 'coverage_discount_minor' => 0, 'coverage_status' => 'not_applied']);
    $this->post('/coverage', ['interested' => '0'])->assertRedirect('/dashboard');
    $this->assertDatabaseHas('patient_coverage_preferences', ['user_id' => $patient->id, 'interested' => false]);
    $this->actingAs(User::factory()->create(['role' => 'doctor']))->get('/coverage')->assertForbidden();
});

it('records an audited sandbox review once without creating a payout or exposing other doctors earnings', function () {
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
    $patient = User::factory()->create();
    $doctor = User::factory()->create(['role' => 'doctor']);
    $other = User::factory()->create(['role' => 'doctor']);
    $admin = User::factory()->create(['role' => 'admin']);
    $profile = PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $id = DB::table('consultations')->insertGetId([
        'reference' => (string) Str::uuid(), 'patient_id' => $patient->id, 'doctor_id' => $doctor->id,
        'profile_version_id' => $profile->id, 'status' => 'completed', 'encrypted_concern' => 'fictional',
        'requested_at' => now(), 'amount_minor' => 50000, 'payment_status' => 'captured',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('consultation_payments')->insert([
        'consultation_id' => $id, 'reference' => (string) Str::uuid(), 'amount_minor' => 50000,
        'doctor_fee_minor' => 30000, 'currency' => 'PHP', 'state' => 'captured', 'captured_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    DB::table('doctor_earnings')->insert([
        'consultation_id' => $id, 'doctor_id' => $doctor->id, 'amount_minor' => 30000,
        'currency' => 'PHP', 'state' => 'sandbox_pending_settlement', 'created_at' => now(),
    ]);
    $data = ['reference' => 'fictional-statement-1', 'observed_minor' => 50000, 'password' => 'password', 'confirmed' => '1'];
    $this->actingAs($patient)->get('/admin/settlements')->assertForbidden();
    $this->actingAs($admin)->get('/admin/settlements')->assertOk()->assertSee('Payment reconciliation');
    $this->post("/admin/settlements/$id", array_replace($data, ['observed_minor' => 49000]))->assertConflict();
    $this->post("/admin/settlements/$id", $data)->assertRedirect('/admin/settlements');
    $this->post("/admin/settlements/$id", $data)->assertConflict();
    $this->assertDatabaseHas('sandbox_settlement_reviews', ['consultation_id' => $id, 'reviewer_id' => $admin->id, 'observed_minor' => 50000]);
    $this->assertDatabaseHas('doctor_earnings', ['consultation_id' => $id, 'state' => 'sandbox_reviewed']);
    $summary = app(SettlementReview::class);
    expect((int) $summary->summary($doctor)['reviewed'])->toBe(30000);
    expect((int) $summary->summary($other)['total'])->toBe(0);
});

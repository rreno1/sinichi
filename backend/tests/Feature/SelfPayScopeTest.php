<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

it('keeps the MVP self-pay without retired routes or schema', function () {
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);

    $this->actingAs($patient)->get('/dashboard')->assertOk()->assertDontSee('PhilHealth');
    $this->get('/coverage')->assertNotFound();
    $this->post('/coverage', ['interested' => '1'])->assertNotFound();
    $this->get('/consultations')->assertOk()->assertSee('Consultation fee')->assertSee('name="accepted_fee"', false)->assertDontSee('PhilHealth');
    expect(Schema::hasTable('patient_coverage_preferences'))->toBeFalse();
    expect(Schema::hasColumn('consultations', 'coverage_discount_minor'))->toBeFalse();
    expect(Schema::hasColumn('consultations', 'coverage_status'))->toBeFalse();
});

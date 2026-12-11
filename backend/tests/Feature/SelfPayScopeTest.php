<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

it('keeps consultations free without retired payment or coverage routes', function () {
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);

    $this->actingAs($patient)->get('/dashboard')->assertOk()->assertDontSee('PhilHealth');
    $this->get('/coverage')->assertNotFound();
    $this->post('/coverage', ['interested' => '1'])->assertNotFound();
    $this->get('/consultations')->assertOk()->assertSee('Consultations are free')->assertDontSee('name="accepted_fee"', false)->assertDontSee('PhilHealth');
    $this->get('/payment-methods')->assertNotFound();
    $this->post('/consultations/1/payment')->assertNotFound();
    foreach (['patient_payment_preferences', 'consultation_payments', 'doctor_earnings', 'sandbox_settlement_reviews'] as $retired) {
        expect(Schema::hasTable($retired))->toBeFalse();
    }
    expect(Schema::hasColumn('consultations', 'amount_minor'))->toBeFalse();
    expect(Schema::hasColumn('consultations', 'payment_status'))->toBeFalse();
    expect(Schema::hasTable('patient_coverage_preferences'))->toBeFalse();
    expect(Schema::hasColumn('consultations', 'coverage_discount_minor'))->toBeFalse();
    expect(Schema::hasColumn('consultations', 'coverage_status'))->toBeFalse();
});

<?php

use App\Models\Coverage;
use App\Models\Encounter;
use App\Models\IdentityVerification;
use App\Models\User;
use Illuminate\Support\Str;

it('serves an inline private PDF only to its verified patient and denies voided documents', function () {
    $makePatient = function (): User {
        $patient = User::factory()->patient()->onboarded()->create();
        $coverage = Coverage::factory()->create(['user_id' => $patient->id]);
        IdentityVerification::factory()->approved()->create(['user_id' => $patient->id, 'coverage_id' => $coverage->id]);
        return $patient;
    };
    $patient = $makePatient();
    $other = $makePatient();
    $doctor = User::factory()->doctor()->onboarded()->create();
    $visit = Encounter::factory()->create(['user_id' => $patient->id, 'doctor_id' => $doctor->id, 'status' => 'completed']);
    $visit->clinicalNote()->create(['doctor_id' => $doctor->id, 'status' => 'attested', 'version' => 1, 'attested_at' => now()]);
    $doc = $visit->clinicalDocuments()->create([
        'doctor_id' => $doctor->id, 'request_key' => (string) Str::uuid(), 'kind' => 'referral',
        'payload' => ['destination' => 'Synthetic José facility', 'reason' => 'Synthetic QA only.'],
        'issuer_snapshot' => ['name' => 'Synthetic Provider'], 'patient_snapshot' => ['name' => 'Synthetic Patient'],
        'note_version' => 1, 'attested_at' => now(),
    ]);
    $url = "/api/encounters/{$visit->id}/documents/{$doc->id}/pdf";
    $accept = ['Accept' => 'text/html,application/pdf'];
    $this->get($url, $accept)->assertUnauthorized();
    $this->actingAs($other, 'web')->get($url, $accept)->assertNotFound();
    $response = $this->actingAs($patient, 'web')->get($url, $accept)
        ->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="sinichi-medical-document.pdf"')
        ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    expect($response->getContent())->toStartWith('%PDF-');
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
    $doc->voidRecord()->create(['doctor_id' => $doctor->id, 'reason' => 'Synthetic QA cancellation', 'attested_at' => now()]);
    $this->get($url, $accept)->assertNotFound();
    $this->assertDatabaseCount('clinical_access_logs', 1);
});

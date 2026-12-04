<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ClinicalDocuments;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function clinicalDocumentVisit(): array
{
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
    $patient = User::factory()->create();
    $profile = PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id, 'status' => 'approved', 'onboarded_at' => now(),
        'license_expires_on' => now()->addYear()->toDateString(),
        'professional_profile' => Crypt::encryptString(json_encode(['license_number' => '1234567', 'specialty' => 'Fictional specialty'])),
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $id = DB::table('consultations')->insertGetId([
        'reference' => (string) Str::uuid(), 'patient_id' => $patient->id, 'doctor_id' => $doctor->id,
        'profile_version_id' => $profile->id, 'status' => 'in_room',
        'encrypted_concern' => Crypt::encryptString('Fictional'),
        'requested_at' => now(), 'matched_at' => now(), 'patient_joined_at' => now(), 'doctor_joined_at' => now(),
        'created_at' => now(), 'updated_at' => now(),
    ]);

    return [$patient, $doctor, $id];
}

function clinicalDraftPayload(string $kind = 'summary'): array
{
    return [
        'kind' => $kind,
        'fields' => array_fill_keys(array_keys(ClinicalDocuments::FIELDS[$kind]), 'Fictional test content'),
        'password' => 'password', 'reviewed' => '1',
    ];
}

it('creates reviewed structured drafts, protects clinical data and records immutable amendments', function () {
    [$patient, $doctor, $id] = clinicalDocumentVisit();
    $url = "/consultations/$id/clinical-documents";
    $payload = clinicalDraftPayload('prescription');
    $this->actingAs($patient)->postJson($url, $payload)->assertForbidden();
    $this->actingAs($doctor)->postJson($url, array_replace($payload, ['password' => 'wrong']))->assertUnprocessable();
    $this->postJson($url, array_replace($payload, ['fields' => ['generic_name' => 'Incomplete']]))->assertUnprocessable();
    $this->assertDatabaseCount('consultation_documents', 0);
    $this->get("/consultations/$id")->assertOk()->assertSee('Generic medication name');
    $this->postJson($url, $payload)->assertOk()->assertJsonPath('message', 'Reviewed test draft saved.');
    $first = DB::table('consultation_documents')->sole();
    expect($first->encrypted_payload)->not->toContain('Fictional test content');
    $original = json_decode(Crypt::decryptString($first->encrypted_payload), true);
    expect($original['license'])->toBe('1234567');
    $amend = array_replace($payload, ['supersedes' => $first->id, 'reason' => 'Corrected fictional draft']);
    $amend['fields']['instructions'] = 'Amended fictional text';
    $this->postJson($url, $amend)->assertOk();
    $this->postJson($url, $amend)->assertConflict();
    $this->assertDatabaseHas('consultation_documents', ['supersedes_id' => $first->id, 'version' => 2, 'format' => 'structured_v1']);
    expect(DB::table('consultation_documents')->where('id', $first->id)->value('encrypted_payload'))->toBe($first->encrypted_payload);
    $this->get("/consultations/$id/documents/$first->id")->assertOk()->assertSee('Superseded');
    $this->assertDatabaseHas('consultation_document_access', ['document_id' => $first->id, 'actor_id' => $doctor->id, 'action' => 'viewed']);
});

it('serves private inline PDF drafts only to authorized participants and only after completion for patients', function () {
    [$patient, $doctor, $id] = clinicalDocumentVisit();
    $this->actingAs($doctor)->postJson("/consultations/$id/clinical-documents", clinicalDraftPayload())->assertOk();
    $document = DB::table('consultation_documents')->sole();
    $url = "/consultations/$id/documents/$document->id/pdf";
    $this->actingAs($patient)->get($url)->assertNotFound();
    $this->actingAs(User::factory()->create())->get($url)->assertNotFound();
    $this->actingAs($doctor)->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="sinichi-test-document-'.$document->id.'.pdf"')
        ->assertHeader('Cache-Control', 'no-store, private');
    DB::table('consultations')->where('id', $id)->update(['status' => 'completed', 'completed_at' => now()]);
    $response = $this->actingAs($patient)->get($url)->assertOk();
    expect($response->getContent())->toStartWith('%PDF-');
    $this->assertDatabaseHas('consultation_document_access', ['actor_id' => $patient->id, 'document_id' => $document->id, 'action' => 'pdf_viewed']);
    $this->get("/consultations/$id/documents/$document->id")->assertOk()->assertSee('not for medical use');
    $this->get('/dashboard')->assertOk()->assertSee('View billing and document drafts')->assertSee($doctor->name);
    $this->actingAs($doctor)->postJson("/consultations/$id/clinical-documents", clinicalDraftPayload())->assertConflict();
});

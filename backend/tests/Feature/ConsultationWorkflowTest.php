<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ClinicalDocuments;
use App\Services\ConsultationWorkflow;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

function rehearsalUsers(): array
{
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01', 'conditions' => 'Fictional']]);
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id,
        'status' => 'approved',
        'license_expires_on' => now()->addYear()->toDateString(),
        'onboarded_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return [$patient, $doctor];
}

function rehearsalRequest(): array
{
    return [
        'concern' => 'Fictional concern',
        'internet' => '1',
        'power' => '1',
        'privacy' => '1',
        'non_emergency' => '1',
        'fictional' => '1',
    ];
}

function enableRehearsal(): void
{
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true]);
}

it('keeps the rehearsal off by default and blocks unready doctors', function () {
    [$patient, $doctor] = rehearsalUsers();
    $this->actingAs($patient)->get('/consultations')->assertNotFound();
    enableRehearsal();
    DB::table('doctor_applications')->where('user_id', $doctor->id)->update(['onboarded_at' => null]);
    $this->actingAs($doctor)->post('/consultations/availability', ['online' => 1])->assertForbidden();
});

it('runs the fictional patient to doctor workflow without creating payment or earnings', function () {
    enableRehearsal();
    [$patient, $doctor] = rehearsalUsers();
    $this->actingAs($patient)->get('/consultations')->assertOk()->assertSee('No card information');
    $this->post('/consultations', rehearsalRequest())->assertRedirect();
    $id = DB::table('consultations')->sole()->id;
    $this->post('/consultations', rehearsalRequest())->assertStatus(409);
    $this->get('/consultations/'.$id)->assertOk()->assertSee('Waiting for an available doctor');
    $this->post('/consultations/'.$id.'/complete', ['confirm_completion' => '1'])->assertStatus(409);

    $this->actingAs($doctor)->get('/consultations/'.$id)->assertNotFound();
    $this->post('/consultations/availability', ['online' => 1])->assertRedirect('/consultations');
    $this->get('/consultations')->assertOk()->assertSee('Incoming consultation request')->assertDontSee('Fictional concern');
    $this->post('/consultations/'.$id.'/respond', ['accept' => 1])->assertRedirect('/consultations/'.$id);
    $this->post('/consultations/'.$id.'/join', ['consent' => '1'])->assertRedirect();
    $this->actingAs($patient)->post('/consultations/'.$id.'/join', ['consent' => '1'])->assertRedirect();
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'in_room']);

    $this->actingAs($doctor)->get('/consultations/'.$id)->assertOk()->assertSee('SOAP clinical notes');
    $this->post('/consultations/'.$id.'/notes', [
        'subjective' => 'Test symptoms', 'objective' => '', 'assessment' => 'Test assessment', 'plan' => 'Test plan', 'revision' => 0,
    ])->assertRedirect();
    $note = DB::table('consultation_notes')->sole();
    expect($note->encrypted_payload)->not->toContain('Test assessment');
    expect(Crypt::decryptString($note->encrypted_payload))->toContain('Test assessment');
    $this->post('/consultations/'.$id.'/notes', [
        'assessment' => 'Stale', 'plan' => 'Stale', 'revision' => 0,
    ])->assertStatus(409);
    $this->post('/consultations/'.$id.'/documents', ['kind' => 'summary', 'body' => 'Fictional summary'])->assertNotFound();
    $this->postJson('/consultations/'.$id.'/clinical-documents', [
        'kind' => 'summary', 'fields' => array_fill_keys(array_keys(ClinicalDocuments::FIELDS['summary']), 'Fictional summary'),
        'password' => 'password', 'reviewed' => '1',
    ])->assertOk();
    $document = DB::table('consultation_documents')->sole()->id;
    $this->post('/consultations/'.$id.'/ready', ['reviewed' => '1'])->assertRedirect();
    $this->post('/consultations/'.$id.'/complete', ['confirm_completion' => '1'])->assertForbidden();

    $this->actingAs($patient)->get('/consultations/'.$id.'/documents/'.$document)->assertNotFound();
    $this->post('/consultations/'.$id.'/complete', ['confirm_completion' => '1'])->assertRedirect();
    $this->get('/consultations/'.$id.'/documents/'.$document)->assertOk()->assertSee('not for medical use');
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'completed', 'amount_minor' => 0, 'payment_status' => 'not_required']);
    $this->post('/consultations/'.$id.'/complete', ['confirm_completion' => '1'])->assertStatus(409);
    $this->actingAs(User::factory()->create())->get('/consultations/'.$id)->assertNotFound();
});

it('excludes declined requests, prevents a second assignment and handles interruptions', function () {
    enableRehearsal();
    [$patient, $first] = rehearsalUsers();
    [, $second] = rehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $workflow->availability($first, true);
    $workflow->availability($second, true);
    $id = $workflow->request($patient, 'Fictional');
    $workflow->respond($first, $id, false);
    expect($workflow->offer($first))->toBeNull();
    $workflow->respond($second, $id, true);
    $this->actingAs($first)->post('/consultations/'.$id.'/respond', ['accept' => 1])->assertStatus(409);
    $workflow->leave($second, $id);
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'interrupted', 'payment_status' => 'not_required']);
});

it('expires stale requests and presence leases', function () {
    enableRehearsal();
    [$patient, $doctor] = rehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $workflow->availability($doctor, true);
    $id = $workflow->request($patient, 'Fictional');
    $this->travel(46)->seconds();
    expect($workflow->available($doctor))->toBeFalse();
    $this->travel(5)->minutes();
    $workflow->expire();
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'expired']);
});

it('records patient-confirmed clinical completion despite failed payment without capturing funds', function () {
    enableRehearsal();
    [$patient, $doctor] = rehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $workflow->availability($doctor, true);
    $id = $workflow->request($patient, 'Fictional');
    $workflow->respond($doctor, $id, true);
    $workflow->join($doctor, $id);
    $workflow->join($patient, $id);
    $workflow->notes($doctor, $id, ['assessment' => 'Test', 'plan' => 'Test'], 0);
    $workflow->ready($doctor, $id);
    DB::table('consultations')->where('id', $id)->update(['amount_minor' => 50000, 'payment_status' => 'failed']);
    $workflow->complete($patient, $id);
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'completed', 'payment_status' => 'failed']);
    $this->assertDatabaseCount('doctor_earnings', 0);
    $this->assertDatabaseCount('consultation_payments', 0);
});

it('paginates only the signed-in patient visits and keeps the active visit independent of the page', function () {
    enableRehearsal();
    [$patient, $doctor] = rehearsalUsers();
    [$other] = rehearsalUsers();
    $doctor->update(['name' => 'Synthetic Doctor']);
    $workflow = app(ConsultationWorkflow::class);
    $ids = [];
    foreach (range(1, 7) as $number) {
        $id = $workflow->request($patient, 'Private concern '.$number);
        $workflow->leave($patient, $id);
        DB::table('consultations')->where('id', $id)->update(['doctor_id' => $doctor->id, 'status' => 'completed']);
        $ids[] = $id;
    }
    $otherId = $workflow->request($other, 'Other private concern');
    $active = $workflow->request($patient, 'Current private concern');
    $this->actingAs($patient)->get('/dashboard')->assertOk()->assertSee('1–5 of 8 visits')
        ->assertSee('Synthetic Doctor')->assertSee('Resume consultation')->assertDontSee(route('consultations.show', $ids[0]), false)
        ->assertDontSee(route('consultations.show', $otherId), false)->assertDontSee('Private concern');
    $this->get('/dashboard?page=2')->assertOk()->assertSee('6–8 of 8 visits')
        ->assertSee(route('consultations.show', $ids[0]), false)->assertSee(route('consultations.show', $active), false)
        ->assertDontSee(route('consultations.show', $otherId), false);
    $this->get('/consultations?page=2')->assertOk()->assertSee('6–8 of 8 visits')
        ->assertSee('Page 2 of 2')->assertDontSee(route('consultations.show', $otherId), false);
});

it('returns only participant status through the versioned API with existing rehearsal protections', function () {
    [$patient, $doctor] = rehearsalUsers();
    $this->actingAs($patient)->getJson('/api/v1/consultations/1/status')->assertNotFound();
    enableRehearsal();
    $workflow = app(ConsultationWorkflow::class);
    $id = $workflow->request($patient, 'Private fictional concern');
    $url = '/api/v1/consultations/'.$id.'/status';
    $this->getJson($url)->assertOk()->assertExactJson(['status' => 'queued'])->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($doctor)->getJson($url)->assertNotFound();
    $workflow->availability($doctor, true);
    $workflow->respond($doctor, $id, true);
    $this->getJson($url)->assertOk()->assertExactJson(['status' => 'matched']);
    $this->actingAs(User::factory()->create())->getJson($url)->assertNotFound();
    auth()->logout();
    $this->getJson($url)->assertUnauthorized();
});

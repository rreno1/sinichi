<?php

use App\Models\PatientProfileDraft;
use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function draftRevision(User $user): string
{
    return PatientProfileDraft::query()->find($user->id)?->revision ?? '';
}

function completeProfile($test, User $user, string $condition = 'Synthetic recorded condition'): void
{
    $test->actingAs($user);
    $test->post('/onboarding/1', ['revision' => draftRevision($user), 'intent' => 'continue', 'birth_date' => '1990-05-11'])->assertRedirect('/onboarding/2');
    $test->post('/onboarding/2', ['revision' => draftRevision($user), 'intent' => 'continue', 'conditions' => $condition])->assertRedirect('/onboarding/3');
    $test->post('/onboarding/3', ['revision' => draftRevision($user), 'intent' => 'finish'])->assertRedirect('/dashboard');
}

it('resumes a private medical draft and only unlocks the dashboard when the patient finishes', function () {
    $patient = User::factory()->create();
    $this->get('/onboarding')->assertRedirect('/login');
    $this->actingAs($patient)->get('/dashboard')->assertRedirect('/onboarding');
    $this->get('/onboarding/3')->assertRedirect('/onboarding');
    $this->post('/onboarding/1', [
        'revision' => '', 'intent' => 'save', 'birth_date' => '1990-05-11', 'user_id' => 9000,
    ])->assertRedirect('/onboarding/1');
    $this->get('/onboarding')->assertOk()->assertSee('1990-05-11');
    $this->assertDatabaseMissing('patient_profile_drafts', ['user_id' => 9000]);
    $this->assertDatabaseCount('patient_profile_versions', 0);
    $this->post('/onboarding/1', ['revision' => draftRevision($patient), 'intent' => 'continue', 'birth_date' => '1990-05-11'])->assertRedirect('/onboarding/2');
    $this->post('/onboarding/2', ['revision' => draftRevision($patient), 'intent' => 'save', 'allergies' => 'Not sure'])->assertRedirect('/onboarding/2');
    $this->get('/onboarding')->assertOk()->assertSee('Not sure')->assertSee('aria-current="step"', false);

    $this->post('/onboarding/2', ['revision' => draftRevision($patient), 'intent' => 'continue', 'allergies' => 'Not sure'])->assertRedirect('/onboarding/3');
    $this->get('/onboarding/3')->assertOk()->assertSee('Review your profile')->assertSee('Not sure');
    $this->post('/onboarding/3', ['revision' => draftRevision($patient), 'intent' => 'finish'])->assertRedirect('/dashboard');
    $this->assertDatabaseCount('patient_profile_drafts', 0);
    $this->get('/dashboard')->assertOk()
        ->assertSee('See a Doctor Now')->assertSee('My Doctor')->assertSee('Consultation History')
        ->assertSee('Premium · Coming soon')->assertSee('About Premium')->assertDontSee('Schedule a Doctor')
        ->assertHeader('Cache-Control', 'no-store, private');
    $this->get('/onboarding')->assertRedirect('/dashboard');
});

it('encrypts both drafts and saved profiles and never exposes another patient’s details', function () {
    $patient = User::factory()->create();
    $other = User::factory()->create();
    $sensitive = 'Synthetic notes 123 for the named patient only';
    $this->actingAs($patient)->post('/onboarding/1', [
        'intent' => 'continue', 'birth_date' => '1990-05-11',
    ])->assertRedirect('/onboarding/2');
    $this->post('/onboarding/2', ['revision' => draftRevision($patient), 'intent' => 'continue', 'conditions' => $sensitive])->assertRedirect('/onboarding/3');
    expect(DB::table('patient_profile_drafts')->where('user_id', $patient->id)->value('payload'))->not->toContain($sensitive);
    $this->post('/onboarding/3', ['revision' => draftRevision($patient), 'intent' => 'finish'])->assertRedirect('/dashboard');
    expect(DB::table('patient_profile_versions')->where('user_id', $patient->id)->value('payload'))->not->toContain($sensitive);
    $this->get('/profile')->assertOk()->assertSee($sensitive)->assertHeader('Cache-Control', 'no-store, private');
    $this->actingAs($other)->get('/profile?user_id='.$patient->id)->assertRedirect('/onboarding');
    $this->get('/onboarding')->assertDontSee($sensitive);
});

it('keeps older versions unchanged and prevents a stale form from overwriting a newer draft', function () {
    $patient = User::factory()->create();
    completeProfile($this, $patient, 'First record');
    $first = PatientProfileVersion::query()->sole();
    $this->post('/profile/edit')->assertRedirect('/onboarding');
    $revision = draftRevision($patient);
    $this->post('/onboarding/1', ['revision' => $revision, 'intent' => 'continue', 'birth_date' => '1990-05-11'])->assertRedirect('/onboarding/2');
    $this->post('/onboarding/1', ['revision' => $revision, 'intent' => 'save', 'birth_date' => '1991-05-11'])
        ->assertRedirect('/onboarding')->assertSessionHas('status');
    $this->get('/onboarding/1')->assertSee('1990-05-11')->assertDontSee('1991-05-11');
    $this->post('/onboarding/2', ['revision' => draftRevision($patient), 'intent' => 'continue', 'conditions' => 'Updated record'])->assertRedirect('/onboarding/3');
    $this->get('/profile')->assertSee('First record')->assertDontSee('Updated record');
    $this->post('/onboarding/3', ['revision' => draftRevision($patient), 'intent' => 'finish'])->assertRedirect('/dashboard');
    $this->get('/profile')->assertSee('Updated record')->assertDontSee('First record');
    expect($first->fresh()->payload['conditions'])->toBe('First record');
    $this->assertDatabaseCount('patient_profile_versions', 2);
});

it('shows inline validation without flashing sensitive input or letting patients bypass review', function () {
    $patient = User::factory()->create();
    $this->actingAs($patient)->post('/onboarding/3', ['intent' => 'finish'])->assertRedirect('/onboarding');
    $this->post('/onboarding/1', [
        'intent' => 'continue', 'birth_date' => '2120-11-01', 'emergency_name' => '<b>Private contact</b>',
    ])->assertStatus(422)->assertSee('Private contact')->assertDontSee('<b>Private contact</b>', false)
        ->assertSessionMissing('_old_input')->assertHeader('Cache-Control', 'no-store, private');
    $this->assertDatabaseCount('patient_profile_versions', 0);
    $this->actingAs(User::factory()->create(['role' => 'admin']))->get('/profile')->assertForbidden();
    $this->actingAs(User::factory()->unverified()->create())->post('/onboarding/1', ['intent' => 'save'])->assertForbidden();
});

it('gives only the published profile and no unauthorised booking or coverage endpoints', function () {
    completeProfile($this, User::factory()->create());
    foreach (['/appointments', '/coverage', '/consultations'] as $unavailable) {
        $this->post($unavailable)->assertNotFound();
    }
});

it('lets a new patient finish directly after the two input screens without weakening validation', function () {
    $patient = User::factory()->create();
    $this->actingAs($patient)->post('/onboarding/2', ['revision' => '', 'intent' => 'finish'])->assertRedirect('/onboarding');
    $this->assertDatabaseCount('patient_profile_versions', 0);
    $this->post('/onboarding/1', ['revision' => '', 'intent' => 'continue', 'birth_date' => '1990-05-11'])->assertRedirect('/onboarding/2');
    $revision = draftRevision($patient);
    $this->post('/onboarding/2', ['revision' => $revision, 'intent' => 'finish', 'allergies' => str_repeat('a', 1201)])->assertStatus(422);
    $this->assertDatabaseCount('patient_profile_versions', 0);
    $this->post('/onboarding/2', ['revision' => $revision, 'intent' => 'finish', 'allergies' => 'Not sure'])->assertRedirect('/dashboard');
    expect(PatientProfileVersion::query()->where('user_id', $patient->id)->sole()->payload['allergies'])->toBe('Not sure');
    $this->assertDatabaseCount('patient_profile_drafts', 0);
    $this->post('/profile/edit')->assertRedirect('/onboarding');
    $this->post('/onboarding/1', ['revision' => draftRevision($patient), 'intent' => 'continue', 'birth_date' => '1990-05-11'])->assertRedirect('/onboarding/2');
    $this->post('/onboarding/2', ['revision' => draftRevision($patient), 'intent' => 'finish', 'allergies' => 'None'])->assertRedirect('/onboarding');
    $this->assertDatabaseCount('patient_profile_versions', 1);
});

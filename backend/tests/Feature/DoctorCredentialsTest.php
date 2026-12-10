<?php

use App\Models\User;
use App\Notifications\DoctorApplicationUpdated;
use App\Services\DoctorCredentials;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

function credentialApplicant(): User
{
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id,
        'status' => 'credentials_required',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $doctor;
}

function credentialPayload(): array
{
    $data = [
        'license_number' => '1234567',
        'license_expires_on' => now()->addYear()->toDateString(),
        'specialty' => 'General practice',
        'practice_address' => 'Fictional test clinic',
        'phone' => '00000000000',
        'years_practicing' => 3,
        'attestation' => '1',
    ];
    foreach (DoctorCredentials::REQUIRED as $kind) {
        $data['evidence_'.$kind] = UploadedFile::fake()->createWithContent($kind.'.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");
    }

    return $data;
}

it('keeps credential collection disabled by default and denies patients in development', function () {
    $doctor = credentialApplicant();
    $this->actingAs($doctor)->get('/doctor/credentials')->assertNotFound();
    config(['pilot.doctor_review' => true]);
    $this->actingAs(User::factory()->create())->get('/doctor/credentials')->assertForbidden();
    $this->get('/admin/doctors')->assertForbidden();
});

it('encrypts submitted evidence, restricts review and requires explicit checks before orientation', function () {
    config(['pilot.doctor_review' => true]);
    Notification::fake();
    $doctor = credentialApplicant();
    $this->actingAs($doctor)->get('/doctor/credentials')->assertOk();
    $this->get('/doctor/orientation')->assertForbidden();
    $this->post('/doctor/credentials', credentialPayload())->assertRedirect('/doctor/dashboard');
    $this->assertDatabaseHas('doctor_applications', ['user_id' => $doctor->id, 'status' => 'pending_review']);
    $this->assertDatabaseCount('doctor_credentials', 5);
    $file = DB::table('doctor_credentials')->where('user_id', $doctor->id)->first();
    expect($file->encrypted_contents)->not->toContain('%PDF');
    expect(Crypt::decryptString($file->encrypted_contents))->toStartWith('%PDF');
    $this->get('/admin/doctors/'.$doctor->id.'/evidence/'.$file->id)->assertForbidden();
    $this->get('/doctor/credentials')->assertStatus(409);

    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs($admin)->get('/admin/doctors/'.$doctor->id)->assertOk()->assertSee('General practice');
    $this->get('/admin/doctors/'.$doctor->id.'/evidence/'.$file->id)->assertOk()
        ->assertHeader('Content-Type', 'application/octet-stream');
    $this->assertDatabaseHas('doctor_review_access', ['reviewer_id' => $admin->id, 'doctor_id' => $doctor->id, 'credential_id' => $file->id, 'action' => 'evidence_downloaded']);
    $this->from('/admin/doctors/'.$doctor->id)->post('/admin/doctors/'.$doctor->id.'/decision', [
        'decision' => 'approved', 'password' => 'password',
    ])->assertSessionHasErrors('decision');
    $this->assertDatabaseCount('doctor_application_decisions', 0);
    $this->post('/admin/doctors/'.$doctor->id.'/decision', [
        'decision' => 'approved', 'password' => 'password',
        'license_checked' => '1', 'identity_checked' => '1', 'documents_checked' => '1',
    ])->assertRedirect('/admin/doctors/'.$doctor->id);
    $this->assertDatabaseHas('doctor_application_decisions', ['user_id' => $doctor->id, 'reviewer_id' => $admin->id, 'decision' => 'approved']);
    $this->actingAs($doctor)->get('/doctor/orientation')->assertOk();
    $this->post('/doctor/orientation', ['orientation' => '1', 'privacy' => '1', 'completion' => '1'])->assertRedirect('/doctor/dashboard');
    expect(DB::table('doctor_applications')->where('user_id', $doctor->id)->value('onboarded_at'))->not->toBeNull();
    $completed = DB::table('doctor_applications')->where('user_id', $doctor->id)->value('onboarded_at');
    $this->get('/doctor/orientation')->assertRedirect('/doctor/dashboard');
    $this->travel(1)->minutes();
    $this->post('/doctor/orientation', ['orientation' => '1', 'privacy' => '1', 'completion' => '1'])->assertRedirect('/doctor/dashboard');
    expect(DB::table('doctor_applications')->where('user_id', $doctor->id)->value('onboarded_at'))->toBe($completed);
    $this->get('/doctor/dashboard')->assertSee('Orientation completed')->assertSee('disabled');
    Notification::assertSentToTimes($doctor, DoctorApplicationUpdated::class, 2);
});

it('rejects missing evidence without flashing professional details', function () {
    config(['pilot.doctor_review' => true]);
    $doctor = credentialApplicant();
    $this->actingAs($doctor)->from('/doctor/credentials')->post('/doctor/credentials', ['license_number' => '1234567'])
        ->assertSessionHasErrors('evidence_diploma')->assertSessionMissing('_old_input.license_number');
    $this->assertDatabaseCount('doctor_credentials', 0);
});

it('lets verified admins generate a one-time invitation after password confirmation', function () {
    config(['pilot.doctor_review' => true]);
    $admin = User::factory()->create(['role' => 'admin']);
    $this->actingAs(User::factory()->create())->post('/admin/doctor-invitations', ['email' => 'invite@example.test', 'password' => 'password'])->assertForbidden();
    $this->actingAs($admin)->from('/admin/doctors')->post('/admin/doctor-invitations', ['email' => 'invite@example.test', 'password' => 'wrong'])->assertSessionHasErrors('password');
    $this->assertDatabaseCount('doctor_invitations', 0);
    $response = $this->post('/admin/doctor-invitations', ['email' => 'invite@example.test', 'password' => 'password'])->assertOk()->assertViewHas('invitation');
    $token = $response->viewData('invitation');
    $this->assertDatabaseHas('doctor_invitations', ['email' => 'invite@example.test', 'issued_by' => $admin->id, 'digest' => hash('sha256', $token)]);
});

it('rejects malformed phone and all-zero license before storing any credentials', function () {
    config(['pilot.doctor_review' => true]);
    $doctor = credentialApplicant();
    $this->actingAs($doctor)->from('/doctor/credentials')->post('/doctor/credentials', array_replace(credentialPayload(), [
        'license_number' => '0000000', 'phone' => 'not a phone',
    ]))->assertSessionHasErrors(['license_number', 'phone']);
    $this->assertDatabaseCount('doctor_credentials', 0);
    $this->assertDatabaseHas('doctor_applications', ['user_id' => $doctor->id, 'status' => 'credentials_required']);
});

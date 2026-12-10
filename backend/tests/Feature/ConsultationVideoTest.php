<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ClinicalDocuments;
use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function videoRehearsal(): array
{
    config([
        'pilot.consultation_rehearsal' => true,
        'pilot.doctor_review' => true,
        'video.enabled' => true,
        'video.turn_urls' => 'turns:turn.example.test:5349?transport=tcp',
        'video.turn_secret' => str_repeat('s', 48),
    ]);
    $patient = User::factory()->create();
    $profile = PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id, 'status' => 'approved',
        'license_expires_on' => now()->addYear()->toDateString(), 'onboarded_at' => now(),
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

function videoSdp(): string
{
    return "v=0\r\na=fingerprint:sha-256 AA:BB\r\nm=video 9 UDP/TLS/RTP/SAVPF 96\r\na=candidate:1 1 udp 123 192.0.2.10 50000 typ relay\r\n";
}

it('requires configuration, active participants and explicit video consent', function () {
    [$patient, $doctor, $id] = videoRehearsal();
    $client = str_repeat('a', 64);
    config(['video.enabled' => false]);
    $this->actingAs($patient)->postJson("/consultations/$id/video/connect", ['client' => $client, 'consent' => true])->assertNotFound();
    config(['video.enabled' => true]);
    $this->actingAs(User::factory()->create())->postJson("/consultations/$id/video/connect", ['client' => $client, 'consent' => true])->assertNotFound();
    $this->actingAs($patient)->postJson("/consultations/$id/video/connect", ['client' => $client])->assertUnprocessable();
    $this->get("/consultations/$id")->assertOk()->assertSee('Join call')->assertHeader('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
    $result = $this->postJson("/consultations/$id/video/connect", ['client' => $client, 'consent' => true])->assertOk()->json();
    expect($result['iceServers'][0]['credential'])->toBe(base64_encode(hash_hmac('sha1', $result['iceServers'][0]['username'], config('video.turn_secret'), true)));
    expect($result['peerPresent'])->toBeFalse();
    $this->postJson("/consultations/$id/video/connect", ['client' => str_repeat('c', 64), 'consent' => true])->assertConflict();
    DB::table('consultations')->where('id', $id)->update(['status' => 'interrupted']);
    $this->postJson("/consultations/$id/video/poll", ['client' => $client])->assertConflict();
    app(ConsultationVideo::class)->purge();
    $this->assertDatabaseCount('consultation_video_rooms', 0);
});

it('exchanges encrypted relay SDP only between the two assigned browsers and invalidates stale negotiations', function () {
    [$patient, $doctor, $id] = videoRehearsal();
    $a = str_repeat('a', 64);
    $b = str_repeat('b', 64);
    $video = app(ConsultationVideo::class);
    $video->connect($patient, $id, $a);
    $room = $video->connect($doctor, $id, $b);
    $generation = $room['generation'];
    $payload = ['client' => $a, 'generation' => $generation, 'kind' => 'offer', 'sdp' => videoSdp()];
    $this->actingAs($patient)->postJson("/consultations/$id/video/signal", array_replace($payload, ['sdp' => str_replace('typ relay', 'typ host', videoSdp())]))->assertUnprocessable();
    $this->postJson("/consultations/$id/video/signal", $payload)->assertOk();
    $saved = DB::table('consultation_video_rooms')->sole();
    expect($saved->offer)->not->toContain('a=candidate');
    expect(Crypt::decryptString($saved->offer))->toBe(videoSdp());
    expect($saved->patient_client)->not->toBe($a);
    $this->actingAs($doctor)->postJson("/consultations/$id/video/poll", ['client' => $b])->assertOk()->assertJsonPath('remote.sdp', videoSdp());
    $this->postJson("/consultations/$id/video/signal", array_replace($payload, ['client' => $b]))->assertForbidden();
    $this->postJson("/consultations/$id/video/signal", array_replace($payload, ['client' => $b, 'kind' => 'answer']))->assertOk();
    $this->actingAs($patient)->postJson("/consultations/$id/video/poll", ['client' => $a])->assertOk()->assertJsonPath('remote.type', 'answer');
    $video->disconnect($doctor, $id, $b);
    $new = $video->connect($doctor, $id, $b);
    expect($new['generation'])->not->toBe($generation);
    expect($new['remote'])->toBeNull();
    $this->postJson("/consultations/$id/video/signal", $payload)->assertConflict();
});

it('returns updated clinical revisions and document links without a page navigation', function () {
    [, $doctor, $id] = videoRehearsal();
    $this->actingAs($doctor)->postJson("/consultations/$id/notes", [
        'assessment' => 'Fictional assessment', 'plan' => 'Fictional plan', 'revision' => 0,
    ])->assertOk()->assertJsonPath('revision', 1);
    $this->postJson("/consultations/$id/clinical-documents", [
        'kind' => 'summary', 'fields' => array_fill_keys(array_keys(ClinicalDocuments::FIELDS['summary']), 'Fictional draft'),
        'password' => 'password', 'reviewed' => '1',
    ])
        ->assertOk()->assertJsonPath('label', ConsultationWorkflow::DOCUMENTS['summary']);
    $this->postJson("/consultations/$id/ready", ['reviewed' => true])->assertOk()->assertJsonPath('status', 'ready');
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'ready']);
});

it('requests temporary Turnix credentials only for assigned browsers and exposes only the fixed TLS relay', function () {
    [$patient, , $id] = videoRehearsal();
    $http = Http::class;
    $http::preventStrayRequests();
    $http::fake(['https://turnix.io/api/v1/credentials/ice' => $http::response(['iceServers' => [
        ['urls' => ['stun:stun.turnix.io:3478']],
        ['urls' => ['turns:test-region.turnix.io:443?transport=tcp', 'turn:test-region.turnix.io:3478?transport=udp'],
            'username' => 'demo-participant', 'credential' => 'fictional-relay-password'],
    ]])]);
    config(['video.turnix_token' => 'fictional-project-api-token', 'video.turnix_region' => 'test-region']);
    $payload = ['client' => str_repeat('a', 64), 'consent' => true];
    $this->actingAs(User::factory()->create())->postJson("/consultations/$id/video/connect", $payload)->assertNotFound();
    $http::assertNothingSent();
    $this->actingAs($patient)->postJson("/consultations/$id/video/connect", $payload)
        ->assertOk()->assertJsonPath('iceServers.0.urls', ['turns:test-region.turnix.io:443?transport=tcp'])
        ->assertDontSee('fictional-project-api-token');
    $http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer fictional-project-api-token')
        && ! $r->hasHeader('X-TURN-CLIENT-IP') && $r->data() === ['ttl' => 1800, 'fixed_region' => 'test-region']);
    $http::assertSentCount(1);
});

it('does not accept public STUN or an unexpected relay as a fallback', function () {
    [$patient, , $id] = videoRehearsal();
    $http = Http::class;
    $http::preventStrayRequests();
    $http::fake(['https://turnix.io/api/v1/credentials/ice' => $http::response(['iceServers' => [
        ['urls' => ['stun:stun.turnix.io:3478']],
        ['urls' => ['turns:unexpected.example.test:443?transport=tcp'],
            'username' => 'demo-participant', 'credential' => 'fictional-relay-password'],
    ]])]);
    config(['video.turnix_token' => 'fictional-project-api-token', 'video.turnix_region' => 'test-region']);
    $this->actingAs($patient)->postJson("/consultations/$id/video/connect", [
        'client' => str_repeat('a', 64), 'consent' => true,
    ])->assertServiceUnavailable()->assertDontSee('fictional-project-api-token');
});

it('isolates the hosted video rehearsal from public access and payments', function () {
    videoRehearsal();
    app()->instance('env', 'staging');
    $site = 'https://video-rehearsal.example.test';
    config(['app.url' => $site, 'app.debug' => false,
        'pilot.video_sandbox' => true,
        'pilot.video_sandbox_password_hash' => hash('sha256', 'demo-video-password'),
        'session.secure' => true, 'session.encrypt' => true, 'mail.default' => 'array',
        'xendit.enabled' => false, 'xendit.paid_rehearsal' => false, 'xendit.saved_card_rehearsal' => false,
        'video.turnix_token' => 'fictional-project-api-token', 'video.turnix_region' => 'test-region',
    ]);
    $this->get($site.'/login')->assertUnauthorized();
    $this->withBasicAuth('agac-video', 'demo-video-password')->get($site.'/login')->assertOk();
    $this->withoutMiddleware(PreventRequestForgery::class); // Test harness only.
    $patient = User::factory()->create(['email' => 'agac-demo-patient@example.test']);
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $this->post($site.'/login', ['email' => $patient->email, 'password' => 'password'])
        ->assertRedirect($site.'/dashboard');
    $this->get($site.'/dashboard')->assertOk();
    $this->get($site.'/consultations')->assertOk();
    $this->postJson($site.'/consultations/1/payment')->assertNotFound();
    $this->get($site.'/register')->assertNotFound();
    $this->postJson($site.'/webhooks/xendit')->assertNotFound();
    config(['xendit.enabled' => true]);
    $this->get($site.'/login')->assertNotFound();
    config(['xendit.enabled' => false]);
    app()->instance('env', 'production');
    expect(app(ConsultationVideo::class)->enabled())->toBeFalse();
});

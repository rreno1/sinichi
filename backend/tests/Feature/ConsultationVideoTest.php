<?php

use App\Models\User;
use App\Services\ConsultationVideo;
use App\Services\ConsultationWorkflow;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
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
    $profile = \App\Models\PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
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
    $this->get("/consultations/$id")->assertOk()->assertSee('Connect video')->assertHeader('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=()');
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
        'kind' => 'summary', 'fields' => array_fill_keys(array_keys(\App\Services\ClinicalDocuments::FIELDS['summary']), 'Fictional draft'),
        'password' => 'password', 'reviewed' => '1',
    ])
        ->assertOk()->assertJsonPath('label', ConsultationWorkflow::DOCUMENTS['summary']);
    $this->postJson("/consultations/$id/ready", ['reviewed' => true])->assertOk()->assertJsonPath('status', 'ready');
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'ready']);
});

<?php

use App\Services\ConsultationWorkflow;
use App\Services\Payments\XenditClient;
use App\Services\RehearsalEnvironment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    app()->instance('env', 'staging');
    config([
        'app.url' => 'https://pay-sandbox.example.test',
        'app.debug' => false,
        'pilot.synthetic_only' => false,
        'pilot.payment_sandbox' => true,
        'pilot.payment_sandbox_password_hash' => hash('sha256', 'fictional-test-password'),
        'pilot.consultation_rehearsal' => true,
        'pilot.doctor_review' => true,
        'session.secure' => true,
        'session.encrypt' => true,
        'mail.default' => 'array',
        'xendit.enabled' => true,
        'xendit.secret_key' => 'xnd_development_fictional',
        'xendit.business_id' => 'fictional',
        'xendit.webhook_token' => 'fake-callback-fixture',
        'xendit.return_origin' => 'https://pay-sandbox.example.test',
        'premium.rehearsal' => false,
        'video.enabled' => false,
    ]);
    Http::preventStrayRequests();
});

it('requires staging credentials before showing application routes', function () {
    $this->get('https://pay-sandbox.example.test/login')->assertUnauthorized()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('https://different.example.test/login')->assertNotFound();
    $this->get('http://pay-sandbox.example.test/login')->assertNotFound();

    $this->withBasicAuth('agac-uat', 'fictional-test-password')
        ->get('https://pay-sandbox.example.test/login')->assertOk();
    expect(app(XenditClient::class)->enabled())->toBeTrue();
    expect(app(ConsultationWorkflow::class)->enabled())->toBeTrue();
});

it('permits only the exact webhook POST to use provider authentication instead', function () {
    $url = 'https://pay-sandbox.example.test/webhooks/xendit';
    $this->postJson($url, [])->assertForbidden();
    $this->postJson($url, [], ['x-callback-token' => 'fake-callback-fixture'])->assertNoContent();
    $this->get($url)->assertUnauthorized();
    $this->postJson('https://different.example.test/webhooks/xendit', [],
        ['x-callback-token' => 'fake-callback-fixture'])->assertNotFound();
});

it('fails closed even with a test key if the staging configuration is unsafe', function (string $setting, mixed $value) {
    config([$setting => $value]);
    expect(app(XenditClient::class)->enabled())->toBeFalse();
    expect(app(ConsultationWorkflow::class)->enabled())->toBeFalse();
    $this->postJson('https://pay-sandbox.example.test/webhooks/xendit', [])->assertNotFound();
})->with([
    'no credential hash' => ['pilot.payment_sandbox_password_hash', ''],
    'debugging' => ['app.debug', true],
    'unsecured cookies' => ['session.secure', false],
    'production SMTP' => ['mail.default', 'smtp'],
    'video enabled' => ['video.enabled', true],
    'premium enabled' => ['premium.rehearsal', true],
    'wrong return origin' => ['xendit.return_origin', 'https://different.example.test'],
    'synthetic preview' => ['pilot.synthetic_only', true],
]);

it('keeps both payments and workflow closed in production even if staging settings are copied', function () {
    app()->instance('env', 'production');
    expect(RehearsalEnvironment::stagingReady())->toBeFalse();
    expect(app(XenditClient::class)->enabled())->toBeFalse();
    expect(app(ConsultationWorkflow::class)->enabled())->toBeFalse();
    $this->get('https://pay-sandbox.example.test/consultations')->assertRedirect('/login');
    $this->actingAs(paymentPatient())->get('https://pay-sandbox.example.test/consultations')->assertNotFound();
    $this->postJson('https://pay-sandbox.example.test/webhooks/xendit', [],
        ['x-callback-token' => 'fake-callback-fixture'])->assertNotFound();
});

it('does not permit production Xendit keys in the isolated test host', function () {
    config(['xendit.secret_key' => 'xnd_production_fictional']);
    expect(app(XenditClient::class)->enabled())->toBeFalse();
    $this->postJson('https://pay-sandbox.example.test/webhooks/xendit', [],
        ['x-callback-token' => 'fake-callback-fixture'])->assertNotFound();
});

it('records a verified JCB token through the staging webhook with a mocked provider', function () {
    config(['xendit.business_id' => 'test-business']);
    $patient = paymentPatient();
    DB::table('patient_payment_preferences')->insert([
        'user_id' => $patient->id, 'state' => 'pending', 'reference' => 'staging-reference',
        'session_id' => 'ps-test', 'customer_id' => 'cust-test',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    Http::fake([
        'https://api.xendit.co/sessions/ps-test' => Http::response(saveSession('staging-reference', 'COMPLETED')),
        'https://api.xendit.co/v3/payment_tokens/pt-test' => Http::response([
            'payment_token_id' => 'pt-test', 'business_id' => 'test-business', 'customer_id' => 'cust-test',
            'channel_code' => 'CARDS', 'country' => 'PH', 'currency' => 'PHP', 'status' => 'ACTIVE',
            'channel_properties' => ['card_details' => ['network' => 'JCB', 'masked_card_number' => '3337****1234']],
        ]),
    ]);

    $payload = ['event' => 'payment_session.completed', 'data' => ['payment_session_id' => 'ps-test']];
    $this->postJson('https://pay-sandbox.example.test/webhooks/xendit', $payload,
        ['x-callback-token' => 'fake-callback-fixture'])->assertNoContent();
    $this->assertDatabaseHas('patient_payment_preferences', [
        'user_id' => $patient->id, 'state' => 'saved', 'network' => 'JCB', 'last_four' => '1234',
    ]);
});

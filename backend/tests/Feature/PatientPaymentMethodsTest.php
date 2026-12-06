<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\Payments\XenditClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

function xenditTestSettings(): void
{
    config([
        'xendit.enabled' => true,
        'xendit.secret_key' => 'xnd_development_test_only',
        'xendit.webhook_token' => 'test-callback',
        'xendit.business_id' => 'test-business',
        'xendit.return_origin' => 'https://sinichi-test.example',
    ]);
    Http::preventStrayRequests();
}

function paymentPatient(): User
{
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);

    return $patient;
}

function saveSession(string $reference, string $status = 'ACTIVE'): array
{
    return [
        'business_id' => 'test-business',
        'reference_id' => $reference,
        'payment_session_id' => 'ps-test',
        'customer_id' => 'cust-test',
        'session_type' => 'SAVE',
        'currency' => 'PHP',
        'country' => 'PH',
        'amount' => 0,
        'status' => $status,
        'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/ps-test',
        'payment_token_id' => 'pt-test',
    ];
}

it('keeps external payment setup disabled until configured and permits skipping', function () {
    $patient = paymentPatient();
    $this->actingAs($patient)->get('/dashboard')->assertOk();
    $this->get('/payment-methods')->assertOk()->assertSee('Card linking is not available');
    $this->post('/payment-methods/start', ['consent' => '1'])->assertStatus(503);
    $this->assertDatabaseCount('patient_payment_preferences', 0);
    xenditTestSettings();
    $this->get('/dashboard')->assertRedirect('/payment-methods');
    $this->post('/payment-methods/skip')->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertOk();
});

it('creates a consented zero amount hosted session and verifies the token via the provider', function (string $network, string $providerNetwork) {
    xenditTestSettings();
    $patient = paymentPatient();
    $this->actingAs($patient)->get('/payment-methods')->assertOk()->assertSee('Save a card for faster care')->assertSee('Visa, Mastercard, JCB');
    $this->from('/payment-methods')->post('/payment-methods/start')->assertSessionHasErrors('consent');
    Http::fake(['https://api.xendit.co/sessions' => function (Request $request) {
        return Http::response(saveSession($request['reference_id']), 201);
    }]);
    $this->post('/payment-methods/start', ['consent' => '1'])->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    $row = DB::table('patient_payment_preferences')->sole();
    expect($row->state)->toBe('pending');
    expect($row->encrypted_token)->toBeNull();
    Http::assertSent(fn (Request $request) => $request['session_type'] === 'SAVE'
        && $request['amount'] === 0 && $request['allowed_payment_channels'] === ['CARDS']
        && ! isset($request['medical_profile']));
    $this->get('/payment-methods?success=true')->assertOk()->assertSee('Waiting for secure card verification');
    $this->post('/payment-methods/start', ['consent' => '1'])->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    Http::assertSentCount(1);

    Http::fake([
        'https://api.xendit.co/sessions/ps-test' => Http::response(saveSession($row->reference, 'COMPLETED')),
        'https://api.xendit.co/v3/payment_tokens/pt-test' => Http::response([
            'payment_token_id' => 'pt-test', 'business_id' => 'test-business', 'customer_id' => 'cust-test',
            'channel_code' => 'CARDS', 'country' => 'PH', 'currency' => 'PHP', 'status' => 'ACTIVE',
            'channel_properties' => ['card_details' => ['network' => $providerNetwork, 'masked_card_number' => '4111****1111']],
        ]),
    ]);
    $event = ['event' => 'payment_session.completed', 'data' => ['payment_session_id' => 'ps-test']];
    $this->postJson('/webhooks/xendit', $event)->assertForbidden();
    $this->withHeader('x-callback-token', 'test-callback')->postJson('/webhooks/xendit', $event)->assertNoContent();
    $row = DB::table('patient_payment_preferences')->sole();
    expect($row->state)->toBe('saved');
    expect(Crypt::decryptString($row->encrypted_token))->toBe('pt-test');
    expect($row->network)->toBe($network);
    expect($row->last_four)->toBe('1111');
    $this->get('/payment-methods')->assertOk()->assertSee('Saved '.$network)->assertSee('1111')->assertDontSee('pt-test');
    $this->postJson('/webhooks/xendit', $event)->assertNoContent();
    $this->assertDatabaseCount('patient_payment_preferences', 1);
})->with([
    'Visa' => ['VISA', 'VISA'],
    'Mastercard' => ['MASTERCARD', 'MASTERCARD'],
    'JCB' => ['JCB', 'jcb'],
]);

it('does not retry uncertain setup or allow live credentials', function () {
    xenditTestSettings();
    $patient = paymentPatient();
    Http::fake(['https://api.xendit.co/sessions' => Http::response([], 503)]);
    $this->actingAs($patient)->post('/payment-methods/start', ['consent' => '1'])->assertRedirect('/payment-methods');
    $this->post('/payment-methods/start', ['consent' => '1'])->assertStatus(409);
    Http::assertSentCount(1);
    config(['xendit.secret_key' => 'xnd_production_example']);
    expect(app(XenditClient::class)->enabled())->toBeFalse();
});

it('prepares manual authorization and capture transport using centavos and issuer authentication', function () {
    xenditTestSettings();
    Http::fake(['https://api.xendit.co/*' => Http::response(['status' => 'PENDING'])]);
    $client = app(XenditClient::class);
    $client->authorizeSavedCard('reference', 'pt-test', 50025);
    $client->capture('py-test', 50025);
    $client->release('py-test');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/v3/payment_requests')
        && $r['capture_method'] === 'MANUAL' && $r['request_amount'] === 500.25
        && $r['channel_properties']['skip_three_ds'] === false);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/capture') && $r['capture_amount'] === 500.25);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/cancel'));
});

it('removes a linked card only after provider confirmation and blocks other roles', function (string $network) {
    xenditTestSettings();
    $patient = paymentPatient();
    DB::table('patient_payment_preferences')->insert([
        'user_id' => $patient->id, 'state' => 'saved', 'reference' => 'test-removal',
        'customer_id' => 'cust-test', 'encrypted_token' => Crypt::encryptString('pt-test'),
        'network' => $network, 'last_four' => '2222',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $token = ['payment_token_id' => 'pt-test', 'business_id' => 'test-business', 'customer_id' => 'cust-test', 'status' => 'ACTIVE'];
    Http::fake([
        'https://api.xendit.co/v3/payment_tokens/pt-test/cancel' => Http::response(array_replace($token, ['status' => 'CANCELED'])),
        'https://api.xendit.co/v3/payment_tokens/pt-test' => Http::response($token),
    ]);
    $doctor = User::factory()->create(['role' => 'doctor']);
    $this->actingAs($doctor)->post('/payment-methods/remove', ['confirm_remove' => '1'])->assertForbidden();
    $this->actingAs($patient)->post('/payment-methods/remove', ['confirm_remove' => '1'])->assertRedirect('/payment-methods');
    $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'removed', 'encrypted_token' => null]);
})->with(['MASTERCARD', 'JCB']);

it('rejects a token from another customer and does not activate unsupported card networks', function () {
    xenditTestSettings();
    $patient = paymentPatient();
    $this->actingAs($patient);
    DB::table('patient_payment_preferences')->insert([
        'user_id' => $patient->id, 'state' => 'pending', 'reference' => 'reference-test',
        'customer_id' => 'cust-test', 'session_id' => 'ps-test',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $token = [
        'payment_token_id' => 'pt-test', 'business_id' => 'test-business', 'customer_id' => 'cust-wrong',
        'channel_code' => 'CARDS', 'country' => 'PH', 'currency' => 'PHP', 'status' => 'ACTIVE',
        'channel_properties' => ['card_details' => ['network' => 'AMEX']],
    ];
    Http::fake([
        'https://api.xendit.co/sessions/ps-test' => Http::response(saveSession('reference-test', 'COMPLETED')),
        'https://api.xendit.co/v3/payment_tokens/pt-test' => Http::sequence()
            ->push($token)->push(array_replace($token, ['customer_id' => 'cust-test'])),
    ]);
    $this->post('/payment-methods/refresh')->assertSessionHasErrors('payment');
    $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'pending', 'encrypted_token' => null]);
    $this->post('/payment-methods/refresh')->assertRedirect('/payment-methods');
    $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'unsupported', 'network' => null]);
});

it('allows a new SAVE attempt after a definitive provider rejection only', function () {
    xenditTestSettings();
    $patient = paymentPatient();
    Http::fake(['https://api.xendit.co/sessions' => function (Request $request) {
        return count(Http::recorded()) === 0
            ? Http::response(['error_code' => 'REQUEST_FORBIDDEN_ERROR'], 403)
            : Http::response(saveSession($request['reference_id']), 201);
    }]);

    $this->actingAs($patient)->post('/payment-methods/start', ['consent' => '1'])
        ->assertRedirect('/payment-methods')->assertSessionHasErrors('payment');
    $this->assertDatabaseHas('patient_payment_preferences', [
        'user_id' => $patient->id, 'state' => 'not_started', 'reference' => null, 'consented_at' => null,
    ]);
    $this->post('/payment-methods/start', ['consent' => '1'])
        ->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-test');
    $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'pending']);
    Http::assertSentCount(2);
});

it('reconciles an uncertain cancellation from an ownership-checked status read without replaying it', function (bool $immediate) {
    xenditTestSettings();
    $patient = paymentPatient();
    DB::table('patient_payment_preferences')->insert([
        'user_id' => $patient->id, 'state' => 'saved', 'reference' => 'test-removal',
        'customer_id' => 'cust-test', 'encrypted_token' => Crypt::encryptString('pt-test'),
        'token_digest' => str_repeat('0', 64), 'network' => 'VISA', 'last_four' => '2222',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $active = ['payment_token_id' => 'pt-test', 'business_id' => 'test-business', 'customer_id' => 'cust-test', 'status' => 'ACTIVE'];
    $canceled = array_replace($active, ['status' => 'CANCELED']);
    $reads = Http::sequence()->push($active);
    if (! $immediate) {
        $reads->push($active)->push(array_replace($canceled, ['customer_id' => 'cust-other']));
    }
    $reads->push($canceled);
    Http::fake([
        'https://api.xendit.co/v3/payment_tokens/pt-test/cancel' => Http::response([], 503),
        'https://api.xendit.co/v3/payment_tokens/pt-test' => $reads,
    ]);

    $response = $this->actingAs($patient)->post('/payment-methods/remove', ['confirm_remove' => '1'])
        ->assertRedirect('/payment-methods');
    if (! $immediate) {
        $response->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'removing']);
        $this->get('/payment-methods')->assertSee('Check removal status')->assertDontSee('Remove this saved card');
        $this->post('/payment-methods/refresh')->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('patient_payment_preferences', ['user_id' => $patient->id, 'state' => 'removing']);
        $this->post('/payment-methods/refresh')->assertRedirect('/payment-methods');
    }
    $this->assertDatabaseHas('patient_payment_preferences', [
        'user_id' => $patient->id, 'state' => 'removed', 'encrypted_token' => null, 'token_digest' => null,
        'network' => null, 'last_four' => null,
    ]);
    expect(Http::recorded(fn (Request $r) => $r->method() === 'POST'))->toHaveCount(1);
})->with(['immediate status' => true, 'delayed status' => false]);

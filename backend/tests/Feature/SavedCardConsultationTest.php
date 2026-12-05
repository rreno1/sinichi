<?php

use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function savedCardFixture($patient, string $network = 'VISA'): void
{
    config(['xendit.saved_card_rehearsal' => true, 'xendit.three_ds_hosts' => ['issuer-test.example']]);
    DB::table('patient_payment_preferences')->insert([
        'user_id' => $patient->id, 'state' => 'saved', 'reference' => (string) Str::uuid(),
        'customer_id' => 'cust-paid', 'encrypted_token' => Crypt::encryptString('pt-saved'),
        'token_digest' => hash_hmac('sha256', 'pt-saved', config('app.key')),
        'network' => $network, 'last_four' => '4242', 'consented_at' => now(),
        'onboarding_completed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
}

function savedCardToken(string $network = 'VISA'): array
{
    return [
        'payment_token_id' => 'pt-saved', 'business_id' => 'test-business',
        'customer_id' => 'cust-paid', 'channel_code' => 'CARDS', 'status' => 'ACTIVE',
        'country' => 'PH', 'currency' => 'PHP',
        'channel_properties' => ['card_details' => ['network' => $network]],
    ];
}

function savedCardRequest(string $reference, string $status, string $url = 'https://issuer-test.example/challenge'): array
{
    return [
        'reference_id' => $reference, 'payment_token_id' => 'pt-saved',
        'payment_request_id' => 'pr-paid', 'customer_id' => 'cust-paid',
        'business_id' => 'test-business', 'type' => 'PAY', 'channel_code' => 'CARDS',
        'country' => 'PH', 'currency' => 'PHP', 'capture_method' => 'MANUAL',
        'request_amount' => 500, 'status' => $status,
        'latest_payment_id' => $status === 'AUTHORIZED' ? 'py-paid' : null,
        'actions' => $status === 'REQUIRES_ACTION' ? [
            ['type' => 'REDIRECT_CUSTOMER', 'descriptor' => 'WEB_URL', 'value' => $url],
        ] : [],
    ];
}

it('authorizes an explicitly selected saved card once and waits for verified issuer authorization', function (string $network) {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    savedCardFixture($patient, $network);
    $workflow = app(ConsultationWorkflow::class);
    $id = $workflow->request($patient, 'Fictional concern', 50000);
    $workflow->availability($doctor, true);
    $this->actingAs($patient)->get("/consultations/$id")->assertOk()->assertSee($network.' ending 4242')->assertDontSee('pt-saved');
    $requestCount = 0;
    $status = 'REQUIRES_ACTION';
    Http::fake([
        'https://api.xendit.co/v3/payment_tokens/pt-saved' => Http::response(savedCardToken($network)),
        'https://api.xendit.co/v3/payment_requests' => function (Request $r) use (&$requestCount) {
            $requestCount++;

            return Http::response(savedCardRequest($r['reference_id'], 'REQUIRES_ACTION'));
        },
        'https://api.xendit.co/v3/payment_requests/pr-paid' => function () use (&$status) {
            $row = DB::table('consultation_payments')->sole();

            return Http::response(savedCardRequest($row->reference, $status));
        },
        'https://api.xendit.co/v3/payments/py-paid' => function () {
            $row = DB::table('consultation_payments')->sole();

            return Http::response(paidProvider($row->reference, 'AUTHORIZED') + ['payment_token_id' => 'pt-saved']);
        },
    ]);
    $data = ['authorize' => '1', 'method' => 'saved'];
    $this->post("/consultations/$id/payment", $data)->assertRedirect('https://issuer-test.example/challenge');
    $this->post("/consultations/$id/payment", $data)->assertRedirect('https://issuer-test.example/challenge');
    expect($requestCount)->toBe(1);
    expect($workflow->offer($doctor))->toBeNull();
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'awaiting_authorization', 'saved_token_digest' => hash_hmac('sha256', 'pt-saved', config('app.key'))]);
    Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/payment_requests')
        && $r['payment_token_id'] === 'pt-saved' && $r['capture_method'] === 'MANUAL'
        && $r['channel_properties']['skip_three_ds'] === false);
    $status = 'AUTHORIZED';
    $this->post("/consultations/$id/payment/status")->assertRedirect("/consultations/$id");
    expect($workflow->offer($doctor)->id)->toBe($id);
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'authorized', 'encrypted_checkout' => null]);
    $this->assertDatabaseCount('doctor_earnings', 0);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
})->with(['VISA', 'MASTERCARD', 'JCB']);

it('rejects unapproved issuer destinations without retrying a financial mutation', function () {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    savedCardFixture($patient);
    $workflow = app(ConsultationWorkflow::class);
    $id = $workflow->request($patient, 'Fictional', 50000);
    $workflow->availability($doctor, true);
    Http::fake([
        'https://api.xendit.co/v3/payment_tokens/pt-saved' => Http::response(savedCardToken()),
        'https://api.xendit.co/v3/payment_requests' => fn (Request $r) => Http::response(savedCardRequest($r['reference_id'], 'REQUIRES_ACTION')),
        'https://api.xendit.co/v3/payment_requests/pr-paid' => fn () => Http::response(savedCardRequest(DB::table('consultation_payments')->sole()->reference, 'REQUIRES_ACTION', 'https://issuer-test.example.evil.test/challenge')),
    ]);
    $payments = app(PaidConsultations::class);
    expect(fn () => $payments->start($patient, $id, true))->toThrow(XenditUnavailable::class);
    expect(fn () => $payments->start($patient, $id, true))->toThrow(XenditUnavailable::class);
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'awaiting_authorization', 'payment_request_id' => 'pr-paid', 'encrypted_checkout' => null]);
    expect($workflow->offer($doctor))->toBeNull();
    expect(Http::recorded(fn (Request $r) => $r->method() === 'POST')->count())->toBe(1);
});

it('does not use a disabled saved-card feature or a mismatched provider token', function (array $override) {
    paidRehearsalSettings();
    [$patient] = paidRehearsalUsers();
    savedCardFixture($patient);
    $id = app(ConsultationWorkflow::class)->request($patient, 'Fictional', 50000);
    config(['xendit.saved_card_rehearsal' => false]);
    $this->actingAs($patient)->post("/consultations/$id/payment", ['authorize' => '1', 'method' => 'saved'])->assertConflict();
    $this->assertDatabaseCount('consultation_payments', 0);
    config(['xendit.saved_card_rehearsal' => true]);
    Http::fake([
        'https://api.xendit.co/v3/payment_tokens/pt-saved' => Http::response(array_replace(savedCardToken(), $override)),
    ]);
    expect(fn () => app(PaidConsultations::class)->start($patient, $id, true))->toThrow(XenditUnavailable::class);
    $this->assertDatabaseCount('consultation_payments', 0);
    Http::assertNotSent(fn (Request $r) => $r->method() === 'POST');
})->with([
    'wrong customer' => [['customer_id' => 'other-customer']],
    'wrong network' => [['channel_properties' => ['card_details' => ['network' => 'JCB']]]],
]);

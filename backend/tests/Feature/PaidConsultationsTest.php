<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

function paidRehearsalSettings(): void
{
    config([
        'pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true,
        'xendit.enabled' => true, 'xendit.paid_rehearsal' => true,
        'xendit.secret_key' => 'xnd_development_test_only',
        'xendit.webhook_token' => 'test-callback', 'xendit.business_id' => 'test-business',
        'xendit.return_origin' => 'https://sinichi-test.example',
        'xendit.consultation_fee_minor' => 50000, 'xendit.doctor_fee_minor' => 35000,
    ]);
    Http::preventStrayRequests();
}

function paidRehearsalUsers(): array
{
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id, 'status' => 'approved', 'license_expires_on' => now()->addYear()->toDateString(),
        'onboarded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    return [$patient, $doctor];
}

function paidSession(string $reference, string $status): array
{
    return [
        'reference_id' => $reference, 'business_id' => 'test-business', 'country' => 'PH', 'currency' => 'PHP',
        'session_type' => 'PAY', 'capture_method' => 'MANUAL', 'amount' => 500, 'status' => $status,
        'payment_session_id' => 'ps-paid', 'customer_id' => 'cust-paid', 'payment_request_id' => 'pr-paid',
        'payment_id' => 'py-paid', 'payment_link_url' => 'https://checkout-staging.xendit.co/sessions/ps-paid',
    ];
}

function paidProvider(string $reference, string $status): array
{
    return [
        'reference_id' => $reference, 'business_id' => 'test-business', 'country' => 'PH', 'currency' => 'PHP',
        'capture_method' => 'MANUAL', 'request_amount' => 500, 'status' => $status, 'channel_code' => 'CARDS',
        'customer_id' => 'cust-paid', 'payment_request_id' => 'pr-paid', 'payment_id' => 'py-paid',
        'captures' => $status === 'SUCCEEDED' ? [['capture_id' => 'cap-paid', 'capture_amount' => 500]] : [],
    ];
}

it('requires sandbox authorization before dispatch and records earnings only after verified capture', function () {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $payments = app(PaidConsultations::class);
    $id = $workflow->request($patient, 'Fictional concern', 50000);
    $workflow->availability($doctor, true);
    expect($workflow->offer($doctor))->toBeNull();
    Http::fake(['https://api.xendit.co/sessions' => fn (Request $r) => Http::response(paidSession($r['reference_id'], 'ACTIVE'))]);
    $this->actingAs($patient)->post("/consultations/$id/payment", ['authorize' => '1'])->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-paid');
    $row = DB::table('consultation_payments')->sole();
    Http::assertSent(fn (Request $r) => $r['capture_method'] === 'MANUAL' && $r['amount'] === 500 && ! isset($r['concern']));
    expect($workflow->offer($doctor))->toBeNull();
    $this->assertDatabaseCount('doctor_earnings', 0);
    Http::fake([
        'https://api.xendit.co/sessions/ps-paid' => Http::response(paidSession($row->reference, 'COMPLETED')),
        'https://api.xendit.co/v3/payments/py-paid/capture' => Http::response(['status' => 'PENDING']),
        'https://api.xendit.co/v3/payments/py-paid' => Http::sequence()
            ->push(paidProvider($row->reference, 'AUTHORIZED'))->push(paidProvider($row->reference, 'AUTHORIZED'))
            ->push(paidProvider($row->reference, 'SUCCEEDED')),
    ]);
    $payments->reconcile($id);
    expect($workflow->offer($doctor)->id)->toBe($id);
    $workflow->respond($doctor, $id, true);
    $workflow->join($doctor, $id);
    $workflow->join($patient, $id);
    $workflow->notes($doctor, $id, ['assessment' => 'Fictional', 'plan' => 'Fictional'], 0);
    $workflow->ready($doctor, $id);
    $this->assertDatabaseCount('doctor_earnings', 0);
    $workflow->complete($patient, $id);
    $payments->sweep();
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'captured']);
    $this->assertDatabaseHas('doctor_earnings', ['consultation_id' => $id, 'doctor_id' => $doctor->id, 'amount_minor' => 35000, 'state' => 'sandbox_pending_settlement']);
    $payments->sweep();
    $this->assertDatabaseCount('doctor_earnings', 1);
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/capture') && $r['capture_amount'] === 500);
});

it('releases a late authorization for a cancelled request without capture or earnings', function () {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $payments = app(PaidConsultations::class);
    $id = $workflow->request($patient, 'Fictional concern', 50000);
    Http::fake(['https://api.xendit.co/sessions' => fn (Request $r) => Http::response(paidSession($r['reference_id'], 'ACTIVE'))]);
    $payments->start($patient, $id);
    $row = DB::table('consultation_payments')->sole();
    $workflow->leave($patient, $id);
    Http::fake([
        'https://api.xendit.co/sessions/ps-paid' => Http::response(paidSession($row->reference, 'COMPLETED')),
        'https://api.xendit.co/v3/payments/py-paid/cancel' => Http::response(['status' => 'PENDING']),
        'https://api.xendit.co/v3/payments/py-paid' => Http::sequence()->push(paidProvider($row->reference, 'AUTHORIZED'))->push(paidProvider($row->reference, 'CANCELED')),
    ]);
    $payments->reconcile($id);
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'released']);
    $this->assertDatabaseHas('consultations', ['id' => $id, 'status' => 'cancelled']);
    $this->assertDatabaseCount('doctor_earnings', 0);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
});

it('fails closed when paid mode is requested without valid configuration or a matching fee', function () {
    paidRehearsalSettings();
    [$patient] = paidRehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    expect(fn () => $workflow->request($patient, 'Fictional', 49999))->toThrow(HttpException::class);
    config(['xendit.secret_key' => null]);
    expect(fn () => $workflow->request($patient, 'Fictional', 50000))->toThrow(HttpException::class);
    $this->assertDatabaseCount('consultations', 0);
});

it('starts secure new-card checkout directly from the combined request', function () {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $workflow->availability($doctor, true);
    $data = ['concern' => 'Fictional concern', 'readiness' => '1', 'accepted_fee' => 50000, 'authorize' => '1', 'method' => 'new'];
    Http::fake(['https://api.xendit.co/sessions' => fn (Request $r) => Http::response(paidSession($r['reference_id'], 'ACTIVE'))]);
    $this->actingAs($patient)->post('/consultations', $data)->assertRedirect('https://checkout-staging.xendit.co/sessions/ps-paid');
    $id = DB::table('consultations')->sole()->id;
    expect($workflow->offer($doctor))->toBeNull();
    Http::assertSent(fn (Request $r) => $r['capture_method'] === 'MANUAL'
        && $r['success_return_url'] === 'https://sinichi-test.example/consultations?payment_return=1'
        && ! isset($r['concern']));
    $row = DB::table('consultation_payments')->sole();
    Http::fake([
        'https://api.xendit.co/sessions/ps-paid' => Http::response(paidSession($row->reference, 'COMPLETED')),
        'https://api.xendit.co/v3/payments/py-paid' => Http::response(paidProvider($row->reference, 'AUTHORIZED')),
    ]);
    $this->postJson('/consultations/'.$id.'/payment/status')->assertOk()
        ->assertJson(['status' => 'queued', 'payment_state' => 'authorized', 'checkout_available' => false]);
    expect($workflow->offer($doctor)->id)->toBe($id);
    $this->assertDatabaseCount('doctor_earnings', 0);
    Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
});

it('attaches a verified existing new-card session without recreating payment or dispatching early', function () {
    paidRehearsalSettings();
    [$patient, $doctor] = paidRehearsalUsers();
    $workflow = app(ConsultationWorkflow::class);
    $payments = app(PaidConsultations::class);
    $id = $workflow->request($patient, 'Fictional', 50000);
    $workflow->availability($doctor, true);
    Http::fake(['https://api.xendit.co/sessions' => Http::response([], 503)]);
    expect(fn () => $payments->start($patient, $id))->toThrow(XenditUnavailable::class);
    $row = DB::table('consultation_payments')->sole();
    Http::assertSentCount(1);

    Http::fake([
        'https://api.xendit.co/sessions/ps-paid' => Http::sequence()
            ->push(array_replace(paidSession($row->reference, 'ACTIVE'), ['amount' => 1]))
            ->push(paidSession($row->reference, 'ACTIVE')),
        'https://api.xendit.co/customers/cust-paid' => Http::response(['id' => 'cust-paid', 'reference_id' => 'sinichi-patient-'.$patient->id, 'type' => 'INDIVIDUAL']),
    ]);
    $args = ['kind' => 'consultation', 'reference' => $row->reference, 'provider_id' => 'ps-paid'];
    $this->artisan('payments:recover', $args)->assertFailed();
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'creating', 'session_id' => null]);
    $this->artisan('payments:recover', $args)->assertSuccessful();
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'awaiting_authorization', 'session_id' => 'ps-paid']);
    expect($payments->start($patient, $id))->toBe('https://checkout-staging.xendit.co/sessions/ps-paid');
    expect($workflow->offer($doctor))->toBeNull();
    Http::assertNotSent(fn (Request $request) => $request->method() === 'POST');
    $this->assertDatabaseCount('doctor_earnings', 0);
});

<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Models\ConsultationPayment;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

function ledgerConsultation(User $patient): int
{
    $profile = PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);

    return DB::table('consultations')->insertGetId([
        'reference' => (string) Str::uuid(), 'patient_id' => $patient->id,
        'profile_version_id' => $profile->id, 'status' => 'awaiting_payment',
        'encrypted_concern' => Crypt::encryptString('Fictional'),
        'requested_at' => now(), 'amount_minor' => 50000, 'payment_status' => 'pending',
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

function ledgerProvider(object $row, string $status): array
{
    return [
        'payment_id' => 'py-test', 'business_id' => 'test-business',
        'reference_id' => $row->reference, 'payment_request_id' => 'pr-test',
        'customer_id' => 'cust-test', 'channel_code' => 'CARDS',
        'country' => 'PH', 'currency' => 'PHP', 'capture_method' => 'MANUAL',
        'request_amount' => 500, 'status' => $status,
        'captures' => $status === 'SUCCEEDED' ? [['capture_id' => 'cap-test', 'capture_amount' => 500]] : [],
    ];
}

it('reserves an exact amount and captures only a successfully completed consultation', function () {
    config([
        'xendit.enabled' => true,
        'xendit.secret_key' => 'xnd_development_test_only',
        'xendit.webhook_token' => 'test-callback',
        'xendit.business_id' => 'test-business',
        'xendit.return_origin' => 'https://sinichi-test.example',
    ]);
    Http::preventStrayRequests();
    $patient = User::factory()->create();
    $id = ledgerConsultation($patient);
    expect(fn () => ConsultationPayment::reserve(User::factory()->create(), $id, 50000))->toThrow(HttpException::class);
    expect(fn () => ConsultationPayment::reserve($patient, $id, 49999))->toThrow(HttpException::class);
    $row = ConsultationPayment::reserve($patient, $id, 50000);
    ConsultationPayment::attachRequest($id, $row->reference, 'pr-test', 'cust-test');
    $provider = ledgerProvider($row, 'AUTHORIZED');
    Http::fake([
        'https://api.xendit.co/v3/payments/py-test/capture' => Http::response(['status' => 'PENDING']),
        'https://api.xendit.co/v3/payments/py-test' => Http::sequence()
            ->push(array_replace($provider, ['request_amount' => 499]))
            ->push($provider)
            ->push(ledgerProvider($row, 'SUCCEEDED')),
    ]);
    expect(fn () => ConsultationPayment::reconcile($id, 'py-test'))->toThrow(XenditUnavailable::class);
    ConsultationPayment::reconcile($id, 'py-test');
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'authorized']);
    expect(fn () => ConsultationPayment::captureCompleted($id))->toThrow(HttpException::class);
    DB::table('consultations')->where('id', $id)->update([
        'status' => 'completed', 'completed_at' => now(), 'ready_at' => now(),
        'patient_joined_at' => now(), 'doctor_joined_at' => now(),
    ]);
    ConsultationPayment::captureCompleted($id);
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'captured']);
    $this->assertDatabaseHas('consultations', ['id' => $id, 'payment_status' => 'captured']);
    expect(fn () => ConsultationPayment::captureCompleted($id))->toThrow(HttpException::class);
    Http::assertSentCount(4);
});

it('releases a confirmed hold on an abandoned consultation and never captures it', function () {
    config([
        'xendit.enabled' => true,
        'xendit.secret_key' => 'xnd_development_test_only',
        'xendit.webhook_token' => 'test-callback',
        'xendit.business_id' => 'test-business',
        'xendit.return_origin' => 'https://sinichi-test.example',
    ]);
    Http::preventStrayRequests();
    $patient = User::factory()->create();
    $id = ledgerConsultation($patient);
    $row = ConsultationPayment::reserve($patient, $id, 50000);
    ConsultationPayment::attachRequest($id, $row->reference, 'pr-test', 'cust-test');
    DB::table('consultations')->where('id', $id)->update(['status' => 'cancelled', 'closed_at' => now()]);
    Http::fake([
        'https://api.xendit.co/v3/payments/py-test/cancel' => Http::response(['status' => 'PENDING']),
        'https://api.xendit.co/v3/payments/py-test' => Http::sequence()
            ->push(ledgerProvider($row, 'AUTHORIZED'))->push(ledgerProvider($row, 'CANCELED')),
    ]);
    ConsultationPayment::reconcile($id, 'py-test');
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'release_pending']);
    expect(fn () => ConsultationPayment::captureCompleted($id))->toThrow(HttpException::class);
    ConsultationPayment::releaseClosed($id);
    $this->assertDatabaseHas('consultation_payments', ['consultation_id' => $id, 'state' => 'released']);
    expect(fn () => ConsultationPayment::releaseClosed($id))->toThrow(HttpException::class);
});

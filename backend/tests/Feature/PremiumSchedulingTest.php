<?php

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\Premium\Scheduling;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

function premiumTestActors(): array
{
    $admin = User::factory()->create(['role' => 'admin']);
    $doctor = User::factory()->create(['role' => 'doctor']);
    DB::table('doctor_applications')->insert([
        'user_id' => $doctor->id, 'status' => 'approved',
        'license_expires_on' => now()->addYear()->toDateString(),
        'onboarded_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $patient = User::factory()->create();
    PatientProfileVersion::create(['user_id' => $patient->id, 'payload' => ['birth_date' => '1990-01-01']]);

    return [$admin, $doctor, $patient];
}

function enablePremiumFoundation(): void
{
    config(['pilot.consultation_rehearsal' => true, 'pilot.doctor_review' => true, 'premium.rehearsal' => true]);
}

function premiumTestMembership(User $patient, CarbonImmutable $ends): int
{
    // Test fixture only. No application route can grant or sell an entitlement.
    return DB::table('premium_memberships')->insertGetId([
        'patient_id' => $patient->id, 'provider_reference' => (string) Str::uuid(),
        'state' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => $ends,
        'created_at' => now(), 'updated_at' => now(),
    ]);
}

it('shows coming soon without any public enrollment or booking operation', function () {
    [$admin, $doctor, $patient] = premiumTestActors();
    $this->actingAs($patient)->get('/dashboard')->assertOk()->assertSee('Coming soon')
        ->assertSee('My Doctor')->assertSee('About Premium')->assertDontSee('Schedule a Doctor');
    $this->get('/premium')->assertOk()->assertSee('agac telecare Premium')->assertSee('No subscription is available for purchase yet.');
    $this->post('/premium', [])->assertMethodNotAllowed();
    $this->post('/appointments', [])->assertNotFound();
    expect(app(Scheduling::class)->enabled())->toBeFalse();
    enablePremiumFoundation();
    $this->get('/premium')->assertOk()->assertSee('Coming soon');
    $this->post('/appointments', [])->assertNotFound();
    $this->assertDatabaseCount('premium_memberships', 0);
    $this->assertDatabaseCount('appointments', 0);
    $this->actingAs($doctor)->get('/premium')->assertForbidden();
});

it('requires an eligible in-house doctor and valid membership, preventing double booking', function () {
    enablePremiumFoundation();
    [$admin, $doctor, $patient] = premiumTestActors();
    $service = app(Scheduling::class);
    $start = CarbonImmutable::now('UTC')->addDay()->startOfHour();
    $end = $start->addMinutes(30);
    expect(fn () => $service->publish($admin, $doctor, $start, $end))->toThrow(HttpException::class);
    expect(fn () => $service->designate($patient, $doctor, true))->toThrow(HttpException::class);
    $service->designate($admin, $doctor, true);
    $slot = $service->publish($admin, $doctor, $start, $end);
    expect(fn () => $service->publish($admin, $doctor, $start->addMinutes(10), $end->addMinutes(10)))->toThrow(HttpException::class);
    expect(fn () => $service->reserve($patient, $slot))->toThrow(HttpException::class);
    $membership = premiumTestMembership($patient, $start->addMinutes(5));
    expect(fn () => $service->reserve($patient, $slot))->toThrow(HttpException::class);
    DB::table('premium_memberships')->where('id', $membership)->update(['ends_at' => $end->addDay()]);
    $appointment = $service->reserve($patient, $slot);
    $this->assertDatabaseHas('appointments', ['id' => $appointment, 'slot_id' => $slot, 'patient_id' => $patient->id, 'membership_id' => $membership, 'state' => 'reserved']);
    expect(fn () => $service->reserve($patient, $slot))->toThrow(HttpException::class);
    [, $otherDoctor, $otherPatient] = premiumTestActors();
    premiumTestMembership($otherPatient, $end->addDay());
    expect(fn () => $service->reserve($otherPatient, $slot))->toThrow(HttpException::class);
    $service->designate($admin, $otherDoctor, true);
    $otherSlot = $service->publish($admin, $otherDoctor, $start, $end);
    expect(fn () => $service->reserve($patient, $otherSlot))->toThrow(HttpException::class);
    expect(fn () => $service->cancel($otherPatient, $appointment))->toThrow(HttpException::class);
    expect(fn () => $service->designate($admin, $doctor, false))->toThrow(HttpException::class);
    $service->cancel($patient, $appointment);
    $this->assertDatabaseHas('appointments', ['id' => $appointment, 'state' => 'cancelled']);
    $new = $service->reserve($otherPatient, $slot);
    expect($new)->not->toBe($appointment);
    $this->assertDatabaseCount('consultation_payments', 0);
    $this->assertDatabaseCount('consultations', 0);
});

it('fails closed when disabled, unverified or a doctor loses eligibility', function () {
    enablePremiumFoundation();
    [$admin, $doctor, $patient] = premiumTestActors();
    $service = app(Scheduling::class);
    $start = CarbonImmutable::now('UTC')->addDay()->startOfHour();
    $end = $start->addMinutes(30);
    $service->designate($admin, $doctor, true);
    $slot = $service->publish($admin, $doctor, $start, $end);
    premiumTestMembership($patient, $end->addDay());
    DB::table('doctor_applications')->where('user_id', $doctor->id)->update(['status' => 'rejected']);
    expect(fn () => $service->reserve($patient, $slot))->toThrow(HttpException::class);
    config(['premium.rehearsal' => false]);
    expect(fn () => $service->reserve($patient, $slot))->toThrow(HttpException::class);
    $this->assertDatabaseCount('appointments', 0);
});

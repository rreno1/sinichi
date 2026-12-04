<?php

use App\Models\DoctorAvailability;
use App\Models\DoctorShift;
use App\Models\User;

it('restricts roster reads to verified patients with a profile', function () {
    $this->getJson('/api/scheduled-doctors')->assertUnauthorized();
    $this->actingAs(User::factory()->doctor()->onboarded()->create())
        ->getJson('/api/scheduled-doctors')->assertForbidden();
    $this->actingAs(User::factory()->patient()->onboarded()->unverified()->create())
        ->getJson('/api/scheduled-doctors')->assertForbidden();
});

it('lists only the nearest non-ended shift of each approved active doctor', function () {
    $this->freezeTime();
    $now = now();
    $admin = User::factory()->admin()->create();
    $shift = fn (User $doctor, int $start, int $end) => DoctorShift::factory()->create([
        'doctor_id' => $doctor->id, 'created_by' => $admin->id,
        'starts_at' => $now->copy()->addHours($start), 'ends_at' => $now->copy()->addHours($end),
        'fee_centavos' => 12345,
    ]);
    $doctor = function (string $name, bool $approved = true, string $status = 'active') use ($admin, $now): User {
        $user = User::factory()->doctor()->onboarded()->create(['name' => $name, 'account_status' => $status]);
        if ($approved) {
            DoctorAvailability::create(['doctor_id' => $user->id, 'reviewed_by' => $admin->id, 'credential_reviewed_at' => $now, 'online' => false]);
        }
        return $user;
    };
    $a = $doctor('Synthetic One');
    $current = $shift($a, -1, 1);
    $shift($a, 2, 3);
    $shift($a, -3, 0);
    $b = $doctor('Synthetic Two');
    $upcoming = $shift($b, 4, 5);
    $shift($doctor('Unapproved', false), 1, 2);
    $shift($doctor('Suspended', true, 'suspended'), 1, 2);
    $shift($doctor('Outside horizon'), 168, 169);
    $this->actingAs(User::factory()->patient()->onboarded()->create())
        ->getJson('/api/scheduled-doctors')->assertOk()->assertExactJson(['doctors' => [
            ['name' => 'Synthetic One', 'starts_at' => $current->starts_at->toISOString(), 'ends_at' => $current->ends_at->toISOString()],
            ['name' => 'Synthetic Two', 'starts_at' => $upcoming->starts_at->toISOString(), 'ends_at' => $upcoming->ends_at->toISOString()],
        ]]);
});

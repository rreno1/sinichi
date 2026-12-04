<?php

namespace App\Services\Premium;

use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ConsultationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Internal scheduling domain foundation. Not connected to patient booking
 * routes, payment checkout or clinical dispatch until the premium release.
 */
class Scheduling
{
    public function __construct(private ConsultationWorkflow $workflow) {}

    public function enabled(): bool
    {
        return config('premium.rehearsal') && $this->workflow->enabled();
    }

    public function designate(User $admin, User $doctor, bool $enabled): void
    {
        $this->admin($admin);
        $this->locked(function () use ($admin, $doctor, $enabled): void {
            abort_unless($doctor->role === 'doctor', 422);
            if ($enabled) {
                abort_unless($this->workflow->eligible($doctor), 409);
            } else {
                abort_if(DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                    ->where('s.doctor_id', $doctor->id)->where('s.ends_at', '>', now())->where('a.state', 'reserved')->exists(), 409);
                DB::table('appointment_slots')->where('doctor_id', $doctor->id)->where('state', 'open')
                    ->where('ends_at', '>', now())->update(['state' => 'withdrawn', 'updated_at' => now()]);
            }
            $existing = DB::table('in_house_doctors')->where('doctor_id', $doctor->id)->exists();
            $fields = ['enabled' => $enabled, 'updated_by' => $admin->id, 'updated_at' => now()];
            if ($existing) {
                DB::table('in_house_doctors')->where('doctor_id', $doctor->id)->update($fields);
            } else {
                DB::table('in_house_doctors')->insert($fields + ['doctor_id' => $doctor->id, 'created_at' => now()]);
            }
        });
    }

    public function publish(User $admin, User $doctor, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $this->admin($admin);
        $start = $start->utc();
        $end = $end->utc();
        abort_unless($start->isFuture() && $end->greaterThan($start)
            && $start->second === 0 && $end->second === 0, 422);

        return $this->locked(function () use ($admin, $doctor, $start, $end): int {
            abort_unless($this->inHouse($doctor), 409);
            abort_if(DB::table('appointment_slots')->where('doctor_id', $doctor->id)->where('state', 'open')
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists(), 409);

            return DB::table('appointment_slots')->insertGetId([
                'doctor_id' => $doctor->id, 'created_by' => $admin->id,
                'starts_at' => $start, 'ends_at' => $end, 'state' => 'open',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function reserve(User $patient, int $slotId): int
    {
        abort_unless($this->enabled(), 404);
        abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);

        return $this->locked(function () use ($patient, $slotId): int {
            $slot = DB::table('appointment_slots')->where('id', $slotId)->first();
            abort_unless($slot && $slot->state === 'open' && CarbonImmutable::parse($slot->starts_at, 'UTC')->isFuture(), 409);
            $doctor = User::findOrFail($slot->doctor_id);
            abort_unless($this->inHouse($doctor), 409);
            abort_unless(PatientProfileVersion::where('user_id', $patient->id)->exists(), 409);
            // Only an existing verified entitlement may reserve. There is no
            // API, checkout or operator command that can grant membership yet.
            $membership = DB::table('premium_memberships')->where('patient_id', $patient->id)->where('state', 'active')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())
                ->where('ends_at', '>=', $slot->ends_at)->orderByDesc('ends_at')->first();
            abort_unless($membership, 403);
            abort_if(DB::table('appointments')->where('slot_id', $slotId)->where('state', 'reserved')->exists(), 409);
            abort_if(DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                ->where('a.patient_id', $patient->id)->where('a.state', 'reserved')
                ->where('s.starts_at', '<', $slot->ends_at)->where('s.ends_at', '>', $slot->starts_at)->exists(), 409);

            return DB::table('appointments')->insertGetId([
                'reference' => (string) Str::uuid(), 'slot_id' => $slotId, 'patient_id' => $patient->id,
                'membership_id' => $membership->id, 'state' => 'reserved',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    public function cancel(User $patient, int $appointment): void
    {
        abort_unless($this->enabled(), 404);
        abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);
        $this->locked(function () use ($patient, $appointment): void {
            $row = DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                ->where('a.id', $appointment)->where('a.patient_id', $patient->id)
                ->first(['a.id', 'a.state', 's.starts_at']);
            abort_unless($row, 404);
            abort_unless($row->state === 'reserved' && CarbonImmutable::parse($row->starts_at, 'UTC')->isFuture(), 409);
            DB::table('appointments')->where('id', $appointment)->update([
                'state' => 'cancelled', 'cancelled_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    private function inHouse(User $doctor): bool
    {
        return $this->workflow->eligible($doctor)
            && DB::table('in_house_doctors')->where('doctor_id', $doctor->id)->where('enabled', true)->exists();
    }

    private function admin(User $admin): void
    {
        abort_unless($this->enabled(), 404);
        abort_unless($admin->role === 'admin' && $admin->email_verified_at !== null, 403);
    }

    private function locked(callable $callback): mixed
    {
        abort_unless($this->enabled(), 404);

        return DB::transaction(function () use ($callback) {
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();

            return $callback();
        }, attempts: 3);
    }
}

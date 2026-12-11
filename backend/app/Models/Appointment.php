<?php

namespace App\Models;

use App\Services\ConsultationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Internal scheduling domain foundation. Not connected to patient booking
 * routes, payment checkout or clinical dispatch until the premium release.
 */
class Appointment extends Model
{
    protected $fillable = ['reference', 'slot_id', 'patient_id', 'membership_id', 'state', 'created_at', 'updated_at'];

    public static function enabled(): bool
    {
        return config('premium.rehearsal') && app(ConsultationWorkflow::class)->enabled();
    }

    public static function designate(User $admin, User $doctor, bool $enabled): void
    {
        self::admin($admin);
        self::locked(function () use ($admin, $doctor, $enabled): void {
            abort_unless($doctor->role === 'doctor', 422);
            if ($enabled) {
                abort_unless(app(ConsultationWorkflow::class)->eligible($doctor), 409);
            } else {
                abort_if(DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                    ->where('s.doctor_id', $doctor->id)->where('s.ends_at', '>', now())->where('a.state', 'reserved')->exists(), 409);
                AppointmentSlot::query()->where('doctor_id', $doctor->id)->where('state', 'open')
                    ->where('ends_at', '>', now())->update(['state' => 'withdrawn', 'updated_at' => now()]);
            }
            $existing = InHouseDoctor::query()->where('doctor_id', $doctor->id)->exists();
            $fields = ['enabled' => $enabled, 'updated_by' => $admin->id, 'updated_at' => now()];
            if ($existing) {
                InHouseDoctor::query()->where('doctor_id', $doctor->id)->update($fields);
            } else {
                InHouseDoctor::create($fields + ['doctor_id' => $doctor->id, 'created_at' => now()]);
            }
        });
    }

    public static function publish(User $admin, User $doctor, CarbonImmutable $start, CarbonImmutable $end): int
    {
        self::admin($admin);
        $start = $start->utc();
        $end = $end->utc();
        abort_unless($start->isFuture() && $end->greaterThan($start)
            && $start->second === 0 && $end->second === 0, 422);

        return self::locked(function () use ($admin, $doctor, $start, $end): int {
            abort_unless(self::inHouse($doctor), 409);
            abort_if(AppointmentSlot::query()->where('doctor_id', $doctor->id)->where('state', 'open')
                ->where('starts_at', '<', $end)->where('ends_at', '>', $start)->exists(), 409);

            return AppointmentSlot::create([
                'doctor_id' => $doctor->id, 'created_by' => $admin->id,
                'starts_at' => $start, 'ends_at' => $end, 'state' => 'open',
                'created_at' => now(), 'updated_at' => now(),
            ])->id;
        });
    }

    public static function reserve(User $patient, int $slotId): int
    {
        abort_unless(self::enabled(), 404);
        abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);

        return self::locked(function () use ($patient, $slotId): int {
            $slot = AppointmentSlot::query()->where('id', $slotId)->first();
            abort_unless($slot && $slot->state === 'open' && CarbonImmutable::parse($slot->starts_at, 'UTC')->isFuture(), 409);
            $doctor = User::findOrFail($slot->doctor_id);
            abort_unless(self::inHouse($doctor), 409);
            abort_unless(PatientProfileVersion::where('user_id', $patient->id)->exists(), 409);
            // Only an existing verified entitlement may reserve. There is no
            // API, checkout or operator command that can grant membership yet.
            $membership = PremiumMembership::query()->where('patient_id', $patient->id)->where('state', 'active')
                ->where('starts_at', '<=', now())->where('ends_at', '>', now())
                ->where('ends_at', '>=', $slot->ends_at)->orderByDesc('ends_at')->first();
            abort_unless($membership, 403);
            abort_if(self::query()->where('slot_id', $slotId)->where('state', 'reserved')->exists(), 409);
            abort_if(DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                ->where('a.patient_id', $patient->id)->where('a.state', 'reserved')
                ->where('s.starts_at', '<', $slot->ends_at)->where('s.ends_at', '>', $slot->starts_at)->exists(), 409);

            return self::create([
                'reference' => (string) Str::uuid(), 'slot_id' => $slotId, 'patient_id' => $patient->id,
                'membership_id' => $membership->id, 'state' => 'reserved',
                'created_at' => now(), 'updated_at' => now(),
            ])->id;
        });
    }

    public static function cancel(User $patient, int $appointment): void
    {
        abort_unless(self::enabled(), 404);
        abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);
        self::locked(function () use ($patient, $appointment): void {
            $row = DB::table('appointments as a')->join('appointment_slots as s', 's.id', '=', 'a.slot_id')
                ->where('a.id', $appointment)->where('a.patient_id', $patient->id)
                ->first(['a.id', 'a.state', 's.starts_at']);
            abort_unless($row, 404);
            abort_unless($row->state === 'reserved' && CarbonImmutable::parse($row->starts_at, 'UTC')->isFuture(), 409);
            self::query()->where('id', $appointment)->update([
                'state' => 'cancelled', 'cancelled_at' => now(), 'updated_at' => now(),
            ]);
        });
    }

    private static function inHouse(User $doctor): bool
    {
        return app(ConsultationWorkflow::class)->eligible($doctor)
            && InHouseDoctor::query()->where('doctor_id', $doctor->id)->where('enabled', true)->exists();
    }

    private static function admin(User $admin): void
    {
        abort_unless(self::enabled(), 404);
        abort_unless($admin->role === 'admin' && $admin->email_verified_at !== null, 403);
    }

    private static function locked(callable $callback): mixed
    {
        abort_unless(self::enabled(), 404);

        return DB::transaction(function () use ($callback) {
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();

            return $callback();
        }, attempts: 3);
    }
}

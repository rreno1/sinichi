<?php

namespace App\Models;

use App\Services\RehearsalEnvironment;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Consultation extends Model
{
    protected $fillable = ['reference', 'patient_id', 'profile_version_id', 'status', 'encrypted_concern', 'requested_at', 'amount_minor', 'payment_status', 'created_at', 'updated_at'];

    protected $hidden = ['encrypted_concern'];

    public const ACTIVE = ['awaiting_payment', 'queued', 'matched', 'in_room', 'ready'];

    public const DOCUMENTS = [
        'prescription' => 'Prescription draft',
        'certificate' => 'Medical certificate draft',
        'summary' => 'Consultation summary draft',
        'abstract' => 'Clinical abstract draft',
        'laboratory' => 'Laboratory request draft',
        'imaging' => 'Diagnostic imaging request draft',
        'referral' => 'Medical referral draft',
        'back_referral' => 'Back-referral draft',
        'care_instructions' => 'Patient care instructions draft',
    ];

    public static function enabled(): bool
    {
        return config('pilot.consultation_rehearsal') && config('pilot.doctor_review')
            && RehearsalEnvironment::allows() && ! config('pilot.synthetic_only');
    }

    public static function eligible(User $doctor): bool
    {
        return $doctor->role === 'doctor' && $doctor->email_verified_at !== null
            && DB::table('doctor_applications')->where('user_id', $doctor->id)->where('status', 'approved')
                ->whereNotNull('onboarded_at')->where('license_expires_on', '>=', now()->toDateString())->exists();
    }

    public static function workspace(User $user): array
    {
        abort_unless(self::enabled() && $user->email_verified_at !== null && in_array($user->role, ['patient', 'doctor'], true), 403);
        if ($user->role === 'doctor') {
            abort_unless(self::eligible($user), 403);
        }
        self::expire();
        $history = $user->role === 'patient'
            ? DB::table('consultations')->leftJoin('users', 'users.id', '=', 'consultations.doctor_id')
                ->where('consultations.patient_id', $user->id)->orderByDesc('consultations.id')
                ->paginate(5, ['consultations.id', 'consultations.status', 'consultations.requested_at', 'users.name as doctor_name'])
                ->fragment('consultation-history')
            : self::query()->where('doctor_id', $user->id)->orderByDesc('id')->paginate(20);
        $active = self::query()->where($user->role.'_id', $user->id)->whereIn('status', self::ACTIVE)->first();
        $online = $user->role === 'doctor' && self::available($user);
        $wantsConsulting = $user->role === 'doctor' && DB::table('doctor_presence')->where('doctor_id', $user->id)->where('wants_consulting', true)->exists();
        $offer = $online ? self::offer($user) : null;

        $earnings = $user->role === 'doctor' ? DoctorEarning::summaryFor($user) : [];

        return compact('history', 'active', 'online', 'wantsConsulting', 'offer', 'earnings');
    }

    public static function request(User $patient, string $concern, ?int $acceptedFee = null): int
    {
        return self::transaction(function () use ($patient, $concern, $acceptedFee): int {
            $paid = app(\App\Services\Payments\PaidConsultations::class);
            abort_if(config('xendit.paid_rehearsal') && ! $paid->enabled(), 503);
            $fee = $paid->enabled() ? $paid->fee() : 0;
            abort_unless($fee === 0 || $acceptedFee === $fee, 409);
            abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);
            $profile = PatientProfileVersion::where('user_id', $patient->id)->latest('id')->firstOrFail();
            abort_unless(! self::query()->where('patient_id', $patient->id)->whereIn('status', self::ACTIVE)->exists(), 409);
            $id = self::create([
                'reference' => (string) Str::uuid(),
                'patient_id' => $patient->id,
                'profile_version_id' => $profile->id,
                'status' => $fee ? 'awaiting_payment' : 'queued',
                'encrypted_concern' => Crypt::encryptString($concern),
                'requested_at' => now(),
                'amount_minor' => $fee,
                'payment_status' => $fee ? 'pending' : 'not_required',
                'created_at' => now(),
                'updated_at' => now(),
            ])->id;
            self::event($id, $patient, 'requested');

            return $id;
        });
    }

    public static function availability(User $doctor, bool $online): void
    {
        self::transaction(function () use ($doctor, $online): void {
            abort_unless($doctor->role === 'doctor', 403);
            abort_if($online && ! self::eligible($doctor), 403);
            DB::table('doctor_presence')->updateOrInsert(['doctor_id' => $doctor->id], [
                'wants_consulting' => $online,
                'heartbeat_at' => $online ? now() : null,
            ]);
        });
    }

    public static function heartbeat(User $doctor): void
    {
        self::transaction(function () use ($doctor): void {
            abort_unless(self::eligible($doctor), 403);
            DB::table('doctor_presence')->where('doctor_id', $doctor->id)->where('wants_consulting', true)
                ->update(['heartbeat_at' => now()]);
        });
    }

    public static function available(User $doctor): bool
    {
        return self::eligible($doctor)
            && DB::table('doctor_presence')->where('doctor_id', $doctor->id)->where('wants_consulting', true)
                ->where('heartbeat_at', '>=', now()->subSeconds(45))->exists();
    }

    public static function offer(User $doctor): ?object
    {
        if (! self::available($doctor) || self::query()->where('doctor_id', $doctor->id)->whereIn('status', self::ACTIVE)->exists()) {
            return null;
        }

        // No patient identity or medical data is exposed before assignment.
        return self::query()->where('status', 'queued')->where('requested_at', '>=', now()->subMinutes(5))
            ->whereIn('payment_status', ['not_required', 'authorized'])
            ->whereNotIn('id', DB::table('consultation_declines')->where('doctor_id', $doctor->id)->select('consultation_id'))
            ->orderBy('requested_at')->orderBy('id')->first(['id', 'reference', 'requested_at']);
    }

    public static function respond(User $doctor, int $id, bool $accept): void
    {
        self::transaction(function () use ($doctor, $id, $accept): void {
            abort_unless(self::offer($doctor)?->id === $id, 409);
            if (! $accept) {
                DB::table('consultation_declines')->insert(['consultation_id' => $id, 'doctor_id' => $doctor->id]);
                self::event($id, $doctor, 'declined');

                return;
            }
            self::change($id, ['doctor_id' => $doctor->id, 'status' => 'matched', 'matched_at' => now()]);
            self::event($id, $doctor, 'matched');
        });
    }

    public static function participant(User $user, int $id): object
    {
        $row = self::query()->where('id', $id)->first();
        abort_unless($user->email_verified_at !== null && $row && (($user->role === 'patient' && $row->patient_id === $user->id)
            || ($user->role === 'doctor' && $row->doctor_id === $user->id && self::eligible($user))), 404);

        return $row;
    }

    public static function join(User $user, int $id): void
    {
        self::transaction(function () use ($user, $id): void {
            $row = self::participant($user, $id);
            abort_unless(in_array($row->status, ['matched', 'in_room'], true), 409);
            $key = $user->role.'_joined_at';
            if ($row->$key !== null) {
                return;
            }
            $other = $user->role === 'doctor' ? 'patient_joined_at' : 'doctor_joined_at';
            self::change($id, [$key => now(), 'status' => $row->$other ? 'in_room' : 'matched']);
            self::event($id, $user, 'joined');
        });
    }

    public static function notes(User $doctor, int $id, array $payload, int $revision): void
    {
        self::transaction(function () use ($doctor, $id, $payload, $revision): void {
            self::doctorInRoom($doctor, $id);
            $existing = DB::table('consultation_notes')->where('consultation_id', $id)->first();
            abort_unless((int) ($existing->revision ?? 0) === $revision, 409);
            DB::table('consultation_notes')->updateOrInsert(['consultation_id' => $id], [
                'encrypted_payload' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
                'revision' => $revision + 1,
                'updated_at' => now(),
            ]);
        });
    }

    public static function ready(User $doctor, int $id): void
    {
        self::transaction(function () use ($doctor, $id): void {
            self::doctorInRoom($doctor, $id);
            $note = DB::table('consultation_notes')->where('consultation_id', $id)->first();
            abort_unless($note, 409);
            $payload = json_decode(Crypt::decryptString($note->encrypted_payload), true, flags: JSON_THROW_ON_ERROR);
            abort_unless(filled($payload['assessment'] ?? null) && filled($payload['plan'] ?? null), 409);
            self::change($id, ['status' => 'ready', 'ready_at' => now()]);
            self::event($id, $doctor, 'ready');
        });
    }

    public static function complete(User $patient, int $id): void
    {
        self::transaction(function () use ($patient, $id): void {
            $row = self::participant($patient, $id);
            // A payment failure must not prevent recording clinical completion.
            // Capture remains a separate, provider-verified ledger operation.
            abort_unless($patient->role === 'patient' && $row->status === 'ready'
                && $row->patient_joined_at && $row->doctor_joined_at && $row->ready_at, 409);
            self::change($id, ['status' => 'completed', 'completed_at' => now(), 'closed_at' => now()]);
            self::event($id, $patient, 'completed');
        });
    }

    public static function leave(User $user, int $id): void
    {
        self::transaction(function () use ($user, $id): void {
            $row = self::participant($user, $id);
            abort_unless(in_array($row->status, self::ACTIVE, true), 409);
            $status = in_array($row->status, ['queued', 'awaiting_payment'], true) ? 'cancelled' : 'interrupted';
            self::change($id, ['status' => $status, 'closed_at' => now()]);
            self::event($id, $user, $status);
        });
    }

    public static function expire(): void
    {
        self::transaction(fn () => null);
    }

    private static function doctorInRoom(User $doctor, int $id): void
    {
        $row = self::participant($doctor, $id);
        abort_unless($doctor->role === 'doctor' && $row->status === 'in_room', 409);
    }

    private static function transaction(callable $callback): mixed
    {
        abort_unless(self::enabled(), 404);

        return DB::transaction(function () use ($callback) {
            // A single short DB lock serializes queue mutations for this initial MVP.
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();
            $expired = self::query()->where('status', 'queued')->where('requested_at', '<', now()->subMinutes(5))->pluck('id');
            foreach ($expired as $id) {
                self::change($id, ['status' => 'expired', 'closed_at' => now()]);
                self::event($id, null, 'expired');
            }

            $awaiting = self::query()->where('status', 'awaiting_payment')->where('requested_at', '<', now()->subMinutes(15))->pluck('id');
            foreach ($awaiting as $id) {
                self::change($id, ['status' => 'expired', 'closed_at' => now()]);
                self::event($id, null, 'expired');
            }

            return $callback();
        }, attempts: 3);
    }

    private static function change(int $id, array $fields): void
    {
        self::query()->where('id', $id)->update($fields + ['updated_at' => now()]);
    }

    private static function event(int $id, ?User $actor, string $event): void
    {
        DB::table('consultation_events')->insert([
            'consultation_id' => $id, 'actor_id' => $actor?->id, 'event' => $event, 'created_at' => now(),
        ]);
    }
}

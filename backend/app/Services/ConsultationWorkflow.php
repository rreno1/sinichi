<?php

namespace App\Services;

use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ConsultationWorkflow
{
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

    public function enabled(): bool
    {
        return config('pilot.consultation_rehearsal') && config('pilot.doctor_review')
            && app()->environment('local', 'testing') && ! config('pilot.synthetic_only');
    }

    public function eligible(User $doctor): bool
    {
        return $doctor->role === 'doctor' && $doctor->email_verified_at !== null
            && DB::table('doctor_applications')->where('user_id', $doctor->id)->where('status', 'approved')
                ->whereNotNull('onboarded_at')->where('license_expires_on', '>=', now()->toDateString())->exists();
    }

    public function workspace(User $user): array
    {
        abort_unless($this->enabled() && $user->email_verified_at !== null && in_array($user->role, ['patient', 'doctor'], true), 403);
        if ($user->role === 'doctor') {
            abort_unless($this->eligible($user), 403);
        }
        $this->expire();
        $history = DB::table('consultations')->where($user->role.'_id', $user->id)->orderByDesc('id')->paginate(20);
        $active = DB::table('consultations')->where($user->role.'_id', $user->id)->whereIn('status', self::ACTIVE)->first();
        $online = $user->role === 'doctor' && $this->available($user);
        $wantsConsulting = $user->role === 'doctor' && DB::table('doctor_presence')->where('doctor_id', $user->id)->where('wants_consulting', true)->exists();
        $offer = $online ? $this->offer($user) : null;

        $earnings = $user->role === 'doctor' ? app(\App\Services\Payments\SettlementReview::class)->summary($user) : [];

        return compact('history', 'active', 'online', 'wantsConsulting', 'offer', 'earnings');
    }

    public function request(User $patient, string $concern, ?int $acceptedFee = null): int
    {
        return $this->transaction(function () use ($patient, $concern, $acceptedFee): int {
            $paid = app(\App\Services\Payments\PaidConsultations::class);
            abort_if(config('xendit.paid_rehearsal') && ! $paid->enabled(), 503);
            $fee = $paid->enabled() ? $paid->fee() : 0;
            abort_unless($fee === 0 || $acceptedFee === $fee, 409);
            abort_unless($patient->role === 'patient' && $patient->email_verified_at !== null, 403);
            $profile = PatientProfileVersion::where('user_id', $patient->id)->latest('id')->firstOrFail();
            abort_unless(! DB::table('consultations')->where('patient_id', $patient->id)->whereIn('status', self::ACTIVE)->exists(), 409);
            $id = DB::table('consultations')->insertGetId([
                'reference' => (string) Str::uuid(),
                'patient_id' => $patient->id,
                'profile_version_id' => $profile->id,
                'status' => $fee ? 'awaiting_payment' : 'queued',
                'encrypted_concern' => Crypt::encryptString($concern),
                'requested_at' => now(),
                'amount_minor' => $fee,
                'coverage_discount_minor' => 0,
                'coverage_status' => 'not_applied',
                'payment_status' => $fee ? 'pending' : 'not_required',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->event($id, $patient, 'requested');

            return $id;
        });
    }

    public function availability(User $doctor, bool $online): void
    {
        $this->transaction(function () use ($doctor, $online): void {
            abort_unless($doctor->role === 'doctor', 403);
            abort_if($online && ! $this->eligible($doctor), 403);
            DB::table('doctor_presence')->updateOrInsert(['doctor_id' => $doctor->id], [
                'wants_consulting' => $online,
                'heartbeat_at' => $online ? now() : null,
            ]);
        });
    }

    public function heartbeat(User $doctor): void
    {
        $this->transaction(function () use ($doctor): void {
            abort_unless($this->eligible($doctor), 403);
            DB::table('doctor_presence')->where('doctor_id', $doctor->id)->where('wants_consulting', true)
                ->update(['heartbeat_at' => now()]);
        });
    }

    public function available(User $doctor): bool
    {
        return $this->eligible($doctor)
            && DB::table('doctor_presence')->where('doctor_id', $doctor->id)->where('wants_consulting', true)
                ->where('heartbeat_at', '>=', now()->subSeconds(45))->exists();
    }

    public function offer(User $doctor): ?object
    {
        if (! $this->available($doctor) || DB::table('consultations')->where('doctor_id', $doctor->id)->whereIn('status', self::ACTIVE)->exists()) {
            return null;
        }

        // No patient identity or medical data is exposed before assignment.
        return DB::table('consultations')->where('status', 'queued')->where('requested_at', '>=', now()->subMinutes(5))
            ->whereIn('payment_status', ['not_required', 'authorized'])
            ->whereNotIn('id', DB::table('consultation_declines')->where('doctor_id', $doctor->id)->select('consultation_id'))
            ->orderBy('requested_at')->orderBy('id')->first(['id', 'reference', 'requested_at']);
    }

    public function respond(User $doctor, int $id, bool $accept): void
    {
        $this->transaction(function () use ($doctor, $id, $accept): void {
            abort_unless($this->offer($doctor)?->id === $id, 409);
            if (! $accept) {
                DB::table('consultation_declines')->insert(['consultation_id' => $id, 'doctor_id' => $doctor->id]);
                $this->event($id, $doctor, 'declined');

                return;
            }
            $this->change($id, ['doctor_id' => $doctor->id, 'status' => 'matched', 'matched_at' => now()]);
            $this->event($id, $doctor, 'matched');
        });
    }

    public function participant(User $user, int $id): object
    {
        $row = DB::table('consultations')->where('id', $id)->first();
        abort_unless($user->email_verified_at !== null && $row && (($user->role === 'patient' && $row->patient_id === $user->id)
            || ($user->role === 'doctor' && $row->doctor_id === $user->id && $this->eligible($user))), 404);

        return $row;
    }

    public function join(User $user, int $id): void
    {
        $this->transaction(function () use ($user, $id): void {
            $row = $this->participant($user, $id);
            abort_unless(in_array($row->status, ['matched', 'in_room'], true), 409);
            $key = $user->role.'_joined_at';
            if ($row->$key !== null) {
                return;
            }
            $other = $user->role === 'doctor' ? 'patient_joined_at' : 'doctor_joined_at';
            $this->change($id, [$key => now(), 'status' => $row->$other ? 'in_room' : 'matched']);
            $this->event($id, $user, 'joined');
        });
    }

    public function notes(User $doctor, int $id, array $payload, int $revision): void
    {
        $this->transaction(function () use ($doctor, $id, $payload, $revision): void {
            $this->doctorInRoom($doctor, $id);
            $existing = DB::table('consultation_notes')->where('consultation_id', $id)->first();
            abort_unless((int) ($existing->revision ?? 0) === $revision, 409);
            DB::table('consultation_notes')->updateOrInsert(['consultation_id' => $id], [
                'encrypted_payload' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
                'revision' => $revision + 1,
                'updated_at' => now(),
            ]);
        });
    }

    public function document(User $doctor, int $id, string $kind, string $body): int
    {
        return $this->transaction(function () use ($doctor, $id, $kind, $body): int {
            $this->doctorInRoom($doctor, $id);
            abort_unless(array_key_exists($kind, self::DOCUMENTS), 422);
            abort_if(DB::table('consultation_documents')->where('consultation_id', $id)->count() >= 20, 422);
            return DB::table('consultation_documents')->insertGetId([
                'consultation_id' => $id,
                'kind' => $kind,
                'encrypted_payload' => Crypt::encryptString($body),
                'created_at' => now(),
            ]);
        });
    }

    public function ready(User $doctor, int $id): void
    {
        $this->transaction(function () use ($doctor, $id): void {
            $this->doctorInRoom($doctor, $id);
            $note = DB::table('consultation_notes')->where('consultation_id', $id)->first();
            abort_unless($note, 409);
            $payload = json_decode(Crypt::decryptString($note->encrypted_payload), true, flags: JSON_THROW_ON_ERROR);
            abort_unless(filled($payload['assessment'] ?? null) && filled($payload['plan'] ?? null), 409);
            $this->change($id, ['status' => 'ready', 'ready_at' => now()]);
            $this->event($id, $doctor, 'ready');
        });
    }

    public function complete(User $patient, int $id): void
    {
        $this->transaction(function () use ($patient, $id): void {
            $row = $this->participant($patient, $id);
            abort_unless($patient->role === 'patient' && $row->status === 'ready'
                && (($row->amount_minor === 0 && $row->payment_status === 'not_required')
                    || ($row->amount_minor > 0 && $row->payment_status === 'authorized' && app(\App\Services\Payments\PaidConsultations::class)->enabled())), 409);
            $this->change($id, ['status' => 'completed', 'completed_at' => now(), 'closed_at' => now()]);
            $this->event($id, $patient, 'completed');
        });
    }

    public function leave(User $user, int $id): void
    {
        $this->transaction(function () use ($user, $id): void {
            $row = $this->participant($user, $id);
            abort_unless(in_array($row->status, self::ACTIVE, true), 409);
            $status = in_array($row->status, ['queued', 'awaiting_payment'], true) ? 'cancelled' : 'interrupted';
            $this->change($id, ['status' => $status, 'closed_at' => now()]);
            $this->event($id, $user, $status);
        });
    }

    public function expire(): void
    {
        $this->transaction(fn () => null);
    }

    private function doctorInRoom(User $doctor, int $id): void
    {
        $row = $this->participant($doctor, $id);
        abort_unless($doctor->role === 'doctor' && $row->status === 'in_room', 409);
    }

    private function transaction(callable $callback): mixed
    {
        abort_unless($this->enabled(), 404);

        return DB::transaction(function () use ($callback) {
            // A single short DB lock serializes queue mutations for this initial MVP.
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();
            $expired = DB::table('consultations')->where('status', 'queued')->where('requested_at', '<', now()->subMinutes(5))->pluck('id');
            foreach ($expired as $id) {
                $this->change($id, ['status' => 'expired', 'closed_at' => now()]);
                $this->event($id, null, 'expired');
            }

            $awaiting = DB::table('consultations')->where('status', 'awaiting_payment')->where('requested_at', '<', now()->subMinutes(15))->pluck('id');
            foreach ($awaiting as $id) {
                $this->change($id, ['status' => 'expired', 'closed_at' => now()]);
                $this->event($id, null, 'expired');
            }

            return $callback();
        }, attempts: 3);
    }

    private function change(int $id, array $fields): void
    {
        DB::table('consultations')->where('id', $id)->update($fields + ['updated_at' => now()]);
    }

    private function event(int $id, ?User $actor, string $event): void
    {
        DB::table('consultation_events')->insert([
            'consultation_id' => $id, 'actor_id' => $actor?->id, 'event' => $event, 'created_at' => now(),
        ]);
    }
}

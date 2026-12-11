<?php

namespace App\Models;

use App\Services\ConsultationWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ConsultationDocument extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['consultation_id', 'kind', 'format', 'document_reference', 'supersedes_id', 'version', 'encrypted_payload', 'reviewed_at', 'created_at'];

    protected $hidden = ['encrypted_payload'];

    public const FIELDS = [
        'prescription' => [
            'generic_name' => 'Generic medication name', 'strength_form' => 'Strength and dosage form',
            'dose_route' => 'Dose and route', 'frequency' => 'Frequency', 'duration' => 'Duration',
            'quantity' => 'Quantity', 'instructions' => 'Instructions and precautions',
        ],
        'certificate' => [
            'purpose' => 'Purpose of certificate', 'findings' => 'Clinically supported findings',
            'recommendation' => 'Recommendation or period (if appropriate)', 'limitations' => 'Remote assessment limitations',
        ],
        'summary' => [
            'concern' => 'Presenting concern', 'findings' => 'Relevant findings', 'assessment' => 'Assessment',
            'plan' => 'Treatment plan', 'follow_up' => 'Follow-up and warning signs',
        ],
        'abstract' => [
            'history' => 'Relevant history', 'findings' => 'Relevant findings and investigations',
            'assessment' => 'Assessment', 'course' => 'Clinical course', 'plan' => 'Plan and disposition',
        ],
        'laboratory' => [
            'tests' => 'Requested tests', 'indication' => 'Clinical indication', 'instructions' => 'Preparation and follow-up instructions',
        ],
        'imaging' => [
            'study' => 'Requested study and site', 'indication' => 'Clinical indication', 'instructions' => 'Relevant precautions and instructions',
        ],
        'referral' => [
            'destination' => 'Receiving physician or service', 'reason' => 'Reason and urgency',
            'findings' => 'Relevant findings', 'management' => 'Management to date', 'request' => 'Requested assessment or management',
        ],
        'back_referral' => [
            'destination' => 'Referring physician or service', 'assessment' => 'Assessment',
            'management' => 'Management provided', 'follow_up' => 'Continuing care recommendations',
        ],
        'care_instructions' => [
            'instructions' => 'Care instructions', 'warning_signs' => 'Warning signs and escalation',
            'follow_up' => 'Follow-up plan',
        ],
    ];

    public static function rules(string $kind): array
    {
        $fields = self::FIELDS[$kind] ?? [];
        abort_unless($fields, 422);

        return array_fill_keys(array_map(fn ($key) => 'fields.'.$key, array_keys($fields)), ['required', 'string', 'max:800']);
    }

    public static function createReviewedDraft(User $doctor, int $consultation, string $kind, array $fields, ?int $supersedes, ?string $reason): int
    {
        abort_unless(app(ConsultationWorkflow::class)->enabled(), 404);
        $data = Validator::make(['fields' => $fields], self::rules($kind))->validate()['fields'];

        return DB::transaction(function () use ($doctor, $consultation, $kind, $data, $supersedes, $reason): int {
            // Same transaction boundary as consultation readiness/completion.
            DB::table('consultation_dispatch_lock')->where('id', 1)->lockForUpdate()->first();
            $visit = app(ConsultationWorkflow::class)->participant($doctor, $consultation);
            abort_unless($doctor->role === 'doctor' && $visit->status === 'in_room', 409);
            abort_if(self::query()->where('consultation_id', $consultation)->count() >= 20, 422);
            $previous = null;
            if ($supersedes !== null) {
                $previous = self::query()->where('consultation_id', $consultation)->where('kind', $kind)
                    ->where('id', $supersedes)->where('format', 'structured_v1')->first();
                abort_unless($previous && filled($reason), 422);
                abort_if(self::query()->where('supersedes_id', $supersedes)->exists(), 409);
            }
            $patient = User::findOrFail($visit->patient_id);
            $profile = PatientProfileVersion::where('id', $visit->profile_version_id)->where('user_id', $patient->id)->firstOrFail();
            $application = DB::table('doctor_applications')->where('user_id', $doctor->id)->first();
            $professional = $application->professional_profile
                ? json_decode(Crypt::decryptString($application->professional_profile), true, flags: JSON_THROW_ON_ERROR) : [];
            $payload = [
                'fields' => $data,
                'patient' => $patient->name,
                'birth_date' => $profile->payload['birth_date'] ?? null,
                'doctor' => $doctor->name,
                'license' => $professional['license_number'] ?? null,
                'specialty' => $professional['specialty'] ?? null,
                'address' => $professional['practice_address'] ?? null,
                'amendment_reason' => $reason,
            ];
            $id = self::create([
                'consultation_id' => $consultation, 'kind' => $kind,
                'format' => 'structured_v1', 'document_reference' => (string) Str::uuid(),
                'supersedes_id' => $supersedes, 'version' => $previous ? $previous->version + 1 : 1,
                'encrypted_payload' => Crypt::encryptString(json_encode($payload, JSON_THROW_ON_ERROR)),
                'reviewed_at' => now(), 'created_at' => now(),
            ])->id;
            self::audit($doctor, $id, 'reviewed_draft');

            return $id;
        }, attempts: 3);
    }

    public static function readForParticipant(User $actor, int $consultation, int $document, string $action): array
    {
        $visit = app(ConsultationWorkflow::class)->participant($actor, $consultation);
        abort_unless($actor->role === 'doctor' || $visit->status === 'completed', 404);
        $draft = self::query()->where('consultation_id', $consultation)->where('id', $document)->first();
        abort_unless($draft, 404);
        $superseded = self::query()->where('supersedes_id', $document)->exists();
        $body = Crypt::decryptString($draft->encrypted_payload);
        $payload = $draft->format === 'structured_v1' ? json_decode($body, true, flags: JSON_THROW_ON_ERROR) : ['fields' => ['legacy' => $body]];
        $labels = $draft->format === 'structured_v1' ? self::FIELDS[$draft->kind] : ['legacy' => 'Earlier unstructured draft'];
        self::audit($actor, $document, $action);

        return ['row' => $visit, 'draft' => $draft, 'payload' => $payload, 'labels' => $labels, 'superseded' => $superseded];
    }

    private static function audit(User $actor, int $document, string $action): void
    {
        DB::table('consultation_document_access')->insert([
            'document_id' => $document, 'actor_id' => $actor->id, 'action' => $action, 'created_at' => now(),
        ]);
    }
}

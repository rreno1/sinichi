<?php

namespace App\Services;

use App\Models\PatientProfileDraft;
use App\Models\PatientProfileVersion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatientMedicalProfile
{
    public const REVIEW = 3;

    public const TITLES = [1 => 'About you', 2 => 'Medical history', 3 => 'Review your profile'];

    public const FIELDS = [
        1 => [
            'birth_date' => 'Date of birth',
            'sex_at_birth' => 'Sex assigned at birth (optional)',
            'emergency_name' => 'Contact name',
            'emergency_relationship' => 'Relationship',
            'emergency_phone' => 'Contact phone number',
        ],
        2 => [
            'conditions' => 'Current or past medical conditions',
            'allergies' => 'Known allergies',
            'medications' => 'Current medications and supplements',
            'surgeries' => 'Surgeries and hospital stays',
            'family_history' => 'Relevant family medical history',
            'lifestyle' => 'Relevant lifestyle details',
        ],
    ];

    public const SEX_OPTIONS = [
        'female' => 'Female',
        'male' => 'Male',
        'intersex' => 'Intersex',
        'not_sure' => 'Not sure',
        'prefer_not' => 'Prefer not to say',
    ];

    public function latest(User $patient): ?PatientProfileVersion
    {
        return PatientProfileVersion::query()->where('user_id', $patient->getKey())->orderByDesc('id')->first();
    }

    public function draft(User $patient): ?PatientProfileDraft
    {
        return PatientProfileDraft::query()->find($patient->getKey());
    }

    public function startEdit(User $patient): void
    {
        DB::transaction(function () use ($patient): void {
            $this->lock($patient);
            $version = $this->latest($patient);
            if ($version && ! $this->draft($patient)) {
                PatientProfileDraft::query()->create([
                    'user_id' => $patient->getKey(),
                    'revision' => (string) Str::uuid(),
                    'step' => 1,
                    'payload' => $version->payload,
                ]);
            }
        }, attempts: 3);
    }

    /** @return array{kind: string, step?: int, errors?: MessageBag} */
    public function submit(User $patient, int $step, string $revision, string $intent, #[\SensitiveParameter] array $input): array
    {
        return DB::transaction(function () use ($patient, $step, $revision, $intent, $input): array {
            $this->lock($patient);
            $draft = $this->draft($patient);

            if (! $draft && $this->latest($patient)) {
                return ['kind' => 'finished'];
            }

            if ($step > ($draft?->step ?? 1) || $revision !== ($draft?->revision ?? '')) {
                return ['kind' => 'stale'];
            }

            $data = $draft?->payload ?? [];
            if ($step === self::REVIEW) {
                $validator = Validator::make($data, $this->rules(1, true) + $this->rules(2, true), [], self::FIELDS[1] + self::FIELDS[2]);
                if ($validator->fails()) {
                    return ['kind' => 'invalid', 'errors' => $validator->errors()];
                }

                PatientProfileVersion::query()->create(['user_id' => $patient->getKey(), 'payload' => $validator->validated()]);
                $draft?->delete();

                return ['kind' => 'finished'];
            }

            $validator = Validator::make($input, $this->rules($step, in_array($intent, ['continue', 'finish'], true)), [], self::FIELDS[$step]);
            if ($validator->fails()) {
                return ['kind' => 'invalid', 'errors' => $validator->errors()];
            }

            $data = array_replace($data, $validator->validated());
            if ($step === 2 && $intent === 'finish') {
                // The first-time patient has reviewed both input screens. Keep the
                // explicit review step for edits to already published profiles.
                if ($this->latest($patient)) {
                    return ['kind' => 'stale'];
                }
                $complete = Validator::make($data, $this->rules(1, true) + $this->rules(2, true), [], self::FIELDS[1] + self::FIELDS[2]);
                if ($complete->fails()) {
                    return ['kind' => 'invalid', 'errors' => $complete->errors()];
                }
                PatientProfileVersion::query()->create(['user_id' => $patient->getKey(), 'payload' => $complete->validated()]);
                $draft?->delete();

                return ['kind' => 'finished'];
            }
            $current = max($draft?->step ?? 1, $intent === 'continue' ? $step + 1 : $step);
            $draft ??= new PatientProfileDraft(['user_id' => $patient->getKey()]);
            $draft->fill(['revision' => (string) Str::uuid(), 'step' => $current, 'payload' => $data])->save();

            return ['kind' => 'saved', 'step' => $intent === 'continue' ? $step + 1 : $step];
        }, attempts: 3);
    }

    private function lock(User $patient): void
    {
        User::query()->whereKey($patient->getKey())->lockForUpdate()->firstOrFail();
    }

    private function rules(int $step, bool $complete): array
    {
        if ($step === 1) {
            $rules = [
                'birth_date' => [$complete ? 'required' : 'nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:today'],
                'sex_at_birth' => ['nullable', Rule::in(array_keys(self::SEX_OPTIONS))],
                'emergency_name' => ['nullable', 'string', 'max:100'],
                'emergency_relationship' => ['nullable', 'string', 'max:80'],
                'emergency_phone' => ['nullable', 'string', 'max:30', 'regex:/\A\+?(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)[0-9() .-]+\z/'],
            ];
            if ($complete) {
                $rules['emergency_name'][] = 'required_with:emergency_relationship,emergency_phone';
                $rules['emergency_phone'][] = 'required_with:emergency_name,emergency_relationship';
            }

            return $rules;
        }

        return array_fill_keys(array_keys(self::FIELDS[2]), ['nullable', 'string', 'max:1200']);
    }
}

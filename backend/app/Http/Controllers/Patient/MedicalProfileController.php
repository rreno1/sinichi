<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Models\PatientProfileDraft;
use App\Models\PatientProfileVersion;
use App\Models\User;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MedicalProfileController extends Controller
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

    public function show(Request $request, ?int $step = null): View|RedirectResponse
    {
        $draft = PatientProfileDraft::forPatient($request->user());
        if (! $draft && PatientProfileVersion::latestFor($request->user())) {
            return to_route('dashboard');
        }
        $resume = $draft?->step ?? 1;
        if ($step !== null && $step > $resume) {
            return to_route('onboarding');
        }

        return $this->wizard($step ?? $resume, $draft?->revision ?? '', $draft?->payload ?? []);
    }

    public function save(Request $request, int $step): RedirectResponse|Response
    {
        $revision = $request->input('revision') ?? '';
        $intent = $request->input('intent');
        abort_unless(
            is_string($revision) && strlen($revision) <= 36
            && in_array($intent, $step === self::REVIEW ? ['finish'] : ($step === 2 ? ['save', 'continue', 'finish'] : ['save', 'continue']), true),
            422
        );

        $fields = self::FIELDS[$step] ?? [];
        $input = $request->only(array_keys($fields));
        // Explicitly treat cleared or omitted fields as empty; never let a partial payload silently preserve a value.
        $input += array_fill_keys(array_keys($fields), null);
        $result = $this->submit($request->user(), $step, $revision, $intent, $input);
        if ($result['kind'] === 'finished') {
            return to_route('dashboard')->with('status', 'Your medical profile is saved.');
        }
        if ($result['kind'] === 'stale') {
            return to_route('onboarding')->with('status', 'A newer version of this draft was saved. Review it before making more changes.')
                ->with('status_kind', 'warning');
        }
        if ($result['kind'] === 'invalid') {
            // Show errors in this response only. No medical fields are flashed to the session.
            $draft = PatientProfileDraft::forPatient($request->user());
            $display = array_filter($input, fn ($value) => is_string($value) || $value === null);

            return response()->view('sinichi::patients.onboarding', $this->viewData(
                $step, $revision, array_replace($draft?->payload ?? [], $display), $result['errors']
            ), 422);
        }

        return to_route('onboarding.step', ['step' => $result['step']])
            ->with('status', $intent === 'save' ? 'Draft saved. You can sign out and pick up where you left off.' : 'Step saved.');
    }

    public function profile(Request $request): View|RedirectResponse
    {
        $published = PatientProfileVersion::latestFor($request->user());
        if (! $published) {
            return to_route('onboarding');
        }

        return view('sinichi::patients.profile', [
            ...$this->viewData(self::REVIEW, '', $published->payload),
            'savedAt' => $published->created_at,
            'hasDraft' => PatientProfileDraft::forPatient($request->user()) !== null,
        ]);
    }

    public function edit(Request $request): RedirectResponse
    {
        $this->startEdit($request->user());

        return to_route('onboarding');
    }

    public function dashboard(Request $request): View|RedirectResponse
    {
        if (! PatientProfileVersion::latestFor($request->user())) {
            return to_route('onboarding');
        }
        $workflow = app(ConsultationWorkflow::class);
        $workflowEnabled = $workflow->enabled();
        $paidEnabled = $workflowEnabled && app(PaidConsultations::class)->enabled();
        $workspace = $workflowEnabled ? $workflow->workspace($request->user()) : ['history' => null, 'active' => null];

        return view('sinichi::patients.dashboard', [
            'history' => $workspace['history'],
            'activeVisit' => $workspace['active'],
            'workflowEnabled' => $workflowEnabled,
            'paidEnabled' => $paidEnabled,
        ]);
    }

    private function wizard(int $step, string $revision, #[\SensitiveParameter] array $data): View
    {
        return view('sinichi::patients.onboarding', $this->viewData($step, $revision, $data));
    }

    private function viewData(int $step, string $revision, #[\SensitiveParameter] array $data, ?MessageBag $fieldErrors = null): array
    {
        return [
            'step' => $step,
            'revision' => $revision,
            'data' => $data,
            'steps' => self::TITLES,
            'fields' => self::FIELDS,
            'sexOptions' => self::SEX_OPTIONS,
            'fieldErrors' => $fieldErrors ?? new MessageBag,
            'editing' => PatientProfileVersion::latestFor(auth()->user()) !== null,
        ];
    }

    private function startEdit(User $patient): void
    {
        DB::transaction(function () use ($patient): void {
            $this->lock($patient);
            $version = PatientProfileVersion::latestFor($patient);
            if ($version && ! PatientProfileDraft::forPatient($patient)) {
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
    private function submit(User $patient, int $step, string $revision, string $intent, #[\SensitiveParameter] array $input): array
    {
        return DB::transaction(function () use ($patient, $step, $revision, $intent, $input): array {
            $this->lock($patient);
            $draft = PatientProfileDraft::forPatient($patient);

            if (! $draft && PatientProfileVersion::latestFor($patient)) {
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
                if (PatientProfileVersion::latestFor($patient)) {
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

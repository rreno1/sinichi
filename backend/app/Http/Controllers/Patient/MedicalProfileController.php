<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\ConsultationWorkflow;
use App\Services\PatientMedicalProfile;
use App\Services\Payments\PaidConsultations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\MessageBag;
use Illuminate\View\View;

class MedicalProfileController extends Controller
{
    public function show(Request $request, PatientMedicalProfile $profiles, ?int $step = null): View|RedirectResponse
    {
        $draft = $profiles->draft($request->user());
        if (! $draft && $profiles->latest($request->user())) {
            return to_route('dashboard');
        }
        $resume = $draft?->step ?? 1;
        if ($step !== null && $step > $resume) {
            return to_route('onboarding');
        }

        return $this->wizard($step ?? $resume, $draft?->revision ?? '', $draft?->payload ?? []);
    }

    public function save(Request $request, PatientMedicalProfile $profiles, int $step): RedirectResponse|Response
    {
        $revision = $request->input('revision') ?? '';
        $intent = $request->input('intent');
        abort_unless(
            is_string($revision) && strlen($revision) <= 36
            && in_array($intent, $step === PatientMedicalProfile::REVIEW ? ['finish'] : ($step === 2 ? ['save', 'continue', 'finish'] : ['save', 'continue']), true),
            422
        );

        $fields = PatientMedicalProfile::FIELDS[$step] ?? [];
        $input = $request->only(array_keys($fields));
        // Explicitly treat cleared or omitted fields as empty; never let a partial payload silently preserve a value.
        $input += array_fill_keys(array_keys($fields), null);
        $result = $profiles->submit($request->user(), $step, $revision, $intent, $input);
        if ($result['kind'] === 'finished') {
            return to_route('dashboard')->with('status', 'Your medical profile is saved.');
        }
        if ($result['kind'] === 'stale') {
            return to_route('onboarding')->with('status', 'A newer version of this draft was saved. Review it before making more changes.')
                ->with('status_kind', 'warning');
        }
        if ($result['kind'] === 'invalid') {
            // Show errors in this response only. No medical fields are flashed to the session.
            $draft = $profiles->draft($request->user());
            $display = array_filter($input, fn ($value) => is_string($value) || $value === null);

            return response()->view('sinichi::patients.onboarding', $this->viewData(
                $step, $revision, array_replace($draft?->payload ?? [], $display), $result['errors']
            ), 422);
        }

        return to_route('onboarding.step', ['step' => $result['step']])
            ->with('status', $intent === 'save' ? 'Draft saved. You can sign out and pick up where you left off.' : 'Step saved.');
    }

    public function profile(Request $request, PatientMedicalProfile $profiles): View|RedirectResponse
    {
        $published = $profiles->latest($request->user());
        if (! $published) {
            return to_route('onboarding');
        }

        return view('sinichi::patients.profile', [
            ...$this->viewData(PatientMedicalProfile::REVIEW, '', $published->payload),
            'savedAt' => $published->created_at,
            'hasDraft' => $profiles->draft($request->user()) !== null,
        ]);
    }

    public function edit(Request $request, PatientMedicalProfile $profiles): RedirectResponse
    {
        $profiles->startEdit($request->user());

        return to_route('onboarding');
    }

    public function dashboard(Request $request, PatientMedicalProfile $profiles): View|RedirectResponse
    {
        if (! $profiles->latest($request->user())) {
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
            'steps' => PatientMedicalProfile::TITLES,
            'fields' => PatientMedicalProfile::FIELDS,
            'sexOptions' => PatientMedicalProfile::SEX_OPTIONS,
            'fieldErrors' => $fieldErrors ?? new MessageBag,
            'editing' => app(PatientMedicalProfile::class)->latest(auth()->user()) !== null,
        ];
    }
}

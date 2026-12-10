<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Models\PatientProfileVersion;
use App\Services\ClinicalDocuments;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WorkflowController extends Controller
{
    public function index(Request $request, ConsultationWorkflow $workflow, PaidConsultations $payments): View|RedirectResponse
    {
        $workspace = $workflow->workspace($request->user());
        $patient = $request->user()->role === 'patient';
        if ($patient && $request->boolean('payment_return') && $workspace['active']) {
            return to_route('consultations.show', $workspace['active']->id);
        }
        $savedCard = $patient && ! $workspace['active'] ? $payments->savedCard($request->user()) : null;

        $isDoctor = ! $patient;
        $paidEnabled = $payments->enabled();
        $fee = $paidEnabled ? $payments->fee() : 0;

        return view('sinichi::consultations.index', $workspace + compact('savedCard', 'isDoctor', 'paidEnabled', 'fee'));
    }

    public function request(Request $request, ConsultationWorkflow $workflow, PaidConsultations $payments): RedirectResponse
    {
        // The combined form explicitly affirms every readiness requirement. Older clients
        // must still affirm each requirement individually and authorize separately.
        $combined = $request->has('readiness') || $request->has('authorize') || $request->has('method');
        $readiness = $combined ? ['readiness' => ['accepted']] : [
            'internet' => ['accepted'],
            'power' => ['accepted'],
            'privacy' => ['accepted'],
            'non_emergency' => ['accepted'],
            'fictional' => ['accepted'],
        ];
        $validator = Validator::make($request->all(), [
            'concern' => ['required', 'string', 'max:1200'],
            'accepted_fee' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            ...$readiness,
            ...($combined && $payments->enabled() ? [
                'authorize' => ['accepted'],
                'method' => ['required', 'in:new,saved'],
                'card_reference' => ['required_if:method,saved', 'nullable', 'string', 'max:100'],
            ] : []),
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $data = $validator->validated();
        $saved = ($data['method'] ?? null) === 'saved';
        if ($combined && $saved) {
            $card = $payments->savedCard($request->user());
            abort_unless($card && hash_equals($card->reference, $data['card_reference']), 409);
        }
        $id = $workflow->request($request->user(), $data['concern'], isset($data['accepted_fee']) ? (int) $data['accepted_fee'] : null);
        if ($combined && isset($data['authorize'])) {
            try {
                $url = $payments->start($request->user(), $id, $saved, $data['card_reference'] ?? null);
                if ($url) {
                    return redirect()->away($url);
                }
            } catch (XenditUnavailable) {
                return to_route('consultations.show', $id)->withErrors(['payment' => 'Payment could not be confirmed. Do not start another payment. Contact support if the status remains uncertain.']);
            }
        }

        return to_route('consultations.show', $id);
    }

    public function availability(Request $request, ConsultationWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(['online' => ['required', 'boolean']]);
        $workflow->availability($request->user(), (bool) $data['online']);

        return to_route('consultations.index');
    }

    public function heartbeat(Request $request, ConsultationWorkflow $workflow): JsonResponse
    {
        $workflow->heartbeat($request->user());
        $offer = $workflow->offer($request->user());

        return response()->json(['offer' => $offer?->id, 'online' => $workflow->available($request->user())]);
    }

    public function respond(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse
    {
        $data = $request->validate(['accept' => ['required', 'boolean']]);
        $workflow->respond($request->user(), $consultation, (bool) $data['accept']);

        return $data['accept'] ? to_route('consultations.show', $consultation) : to_route('consultations.index');
    }

    public function show(Request $request, ConsultationWorkflow $workflow, int $consultation): View
    {
        $workflow->expire();
        $user = $request->user();
        $row = $workflow->participant($user, $consultation);
        $doctor = $user->role === 'doctor';
        $profile = null;
        $notes = [];
        $revision = 0;
        $concern = Crypt::decryptString($row->encrypted_concern);
        if ($doctor) {
            $profile = PatientProfileVersion::where('id', $row->profile_version_id)->where('user_id', $row->patient_id)->firstOrFail()->payload;
            $saved = DB::table('consultation_notes')->where('consultation_id', $consultation)->first();
            if ($saved) {
                $notes = json_decode(Crypt::decryptString($saved->encrypted_payload), true, flags: JSON_THROW_ON_ERROR);
                $revision = (int) $saved->revision;
            }
        }
        $documents = ($doctor || $row->status === 'completed')
            ? DB::table('consultation_documents')->where('consultation_id', $consultation)->whereNotIn('id', DB::table('consultation_documents')->whereNotNull('supersedes_id')->select('supersedes_id'))->orderBy('id')->get(['id', 'kind', 'version'])
            : collect();

        $payment = DB::table('consultation_payments')->where('consultation_id', $consultation)->first(['state', 'amount_minor', 'encrypted_checkout']);

        $savedCard = ! $doctor && $row->status === 'awaiting_payment' && ! $payment
            ? app(\App\Services\Payments\PaidConsultations::class)->savedCard($user) : null;

        return view('sinichi::consultations.room', compact('row', 'doctor', 'profile', 'notes', 'revision', 'concern', 'documents', 'payment', 'savedCard'));
    }

    public function status(Request $request, ConsultationWorkflow $workflow, int $consultation): JsonResponse
    {
        $workflow->expire();
        $row = $workflow->participant($request->user(), $consultation);

        return response()->json(['status' => $row->status]);
    }

    public function join(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse
    {
        $request->validate(['consent' => ['accepted']]);
        $workflow->join($request->user(), $consultation);

        return to_route('consultations.show', $consultation);
    }

    public function notes(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'subjective' => ['nullable', 'string', 'max:1500'],
            'objective' => ['nullable', 'string', 'max:1500'],
            'assessment' => ['required', 'string', 'max:1500'],
            'plan' => ['required', 'string', 'max:1500'],
            'revision' => ['required', 'integer', 'min:0'],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Check the required fields and try again.'], 422);
            }

            return back()->withErrors($validator);
        }
        $workflow->notes($request->user(), $consultation, $validator->safe()->except('revision'), (int) $validator->validated()['revision']);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Clinical draft saved.', 'revision' => (int) $validator->validated()['revision'] + 1]);
        }

        return back()->with('status', 'Clinical draft saved.');
    }

    public function viewDocument(Request $request, ClinicalDocuments $documents, int $consultation, int $document): View
    {
        return view('sinichi::consultations.document', $documents->read($request->user(), $consultation, $document, 'viewed'));
    }

    public function ready(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse|JsonResponse
    {
        $request->validate(['reviewed' => ['accepted']]);
        $workflow->ready($request->user(), $consultation);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Waiting for patient confirmation.', 'status' => 'ready']);
        }

        return back();
    }

    public function complete(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse
    {
        $request->validate(['confirm_completion' => ['accepted']]);
        $workflow->complete($request->user(), $consultation);

        return to_route('consultations.show', $consultation);
    }

    public function leave(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse
    {
        $request->validate(['confirm_leave' => ['accepted']]);
        $workflow->leave($request->user(), $consultation);

        return to_route('consultations.index');
    }
}

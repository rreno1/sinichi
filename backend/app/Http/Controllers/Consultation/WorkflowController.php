<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Models\PatientProfileVersion;
use App\Services\ConsultationWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WorkflowController extends Controller
{
    public function index(Request $request, ConsultationWorkflow $workflow): View
    {
        $user = $request->user();
        abort_unless($user->email_verified_at !== null && in_array($user->role, ['patient', 'doctor'], true), 403);
        if ($user->role === 'doctor') {
            abort_unless($workflow->eligible($user), 403);
        }
        $workflow->expire();
        $history = DB::table('consultations')->where($user->role.'_id', $user->id)
            ->orderByDesc('id')->paginate(20);
        $active = DB::table('consultations')->where($user->role.'_id', $user->id)
            ->whereIn('status', ConsultationWorkflow::ACTIVE)->first();
        $offer = $user->role === 'doctor' ? $workflow->offer($user) : null;
        $online = $user->role === 'doctor' && $workflow->available($user);

        return view('sinichi::consultations.index', compact('history', 'active', 'offer', 'online'));
    }

    public function request(Request $request, ConsultationWorkflow $workflow): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'concern' => ['required', 'string', 'max:1200'],
            'internet' => ['accepted'],
            'power' => ['accepted'],
            'privacy' => ['accepted'],
            'non_emergency' => ['accepted'],
            'fictional' => ['accepted'],
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        $id = $workflow->request($request->user(), $validator->validated()['concern']);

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
            ? DB::table('consultation_documents')->where('consultation_id', $consultation)->orderBy('id')->get(['id', 'kind'])
            : collect();

        return view('sinichi::consultations.room', compact('row', 'doctor', 'profile', 'notes', 'revision', 'concern', 'documents'));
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

    public function document(Request $request, ConsultationWorkflow $workflow, int $consultation): RedirectResponse|JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'kind' => ['required', 'in:'.implode(',', array_keys(ConsultationWorkflow::DOCUMENTS))],
            'body' => ['required', 'string', 'max:4000'],
        ]);
        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Check the required fields and try again.'], 422);
            }

            return back()->withErrors($validator);
        }
        $document = $workflow->document($request->user(), $consultation, $validator->validated()['kind'], $validator->validated()['body']);
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Document draft saved.', 'url' => route('consultations.document.show', [$consultation, $document]), 'label' => ConsultationWorkflow::DOCUMENTS[$validator->validated()['kind']]]);
        }

        return back()->with('status', 'Document draft saved.');
    }

    public function viewDocument(Request $request, ConsultationWorkflow $workflow, int $consultation, int $document): View
    {
        $row = $workflow->participant($request->user(), $consultation);
        abort_unless($request->user()->role === 'doctor' || $row->status === 'completed', 404);
        $draft = DB::table('consultation_documents')->where('consultation_id', $consultation)->where('id', $document)->first();
        abort_unless($draft, 404);
        $body = Crypt::decryptString($draft->encrypted_payload);

        return view('sinichi::consultations.document', compact('row', 'draft', 'body'));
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

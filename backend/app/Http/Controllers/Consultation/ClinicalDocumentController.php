<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\ClinicalDocumentPdf;
use App\Services\ClinicalDocuments;
use App\Services\ConsultationWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ClinicalDocumentController extends Controller
{
    public function store(Request $request, ClinicalDocuments $documents, int $consultation): RedirectResponse|JsonResponse
    {
        $kind = $request->input('kind');
        abort_unless(is_string($kind) && isset(ClinicalDocuments::FIELDS[$kind]), 422);
        $validator = Validator::make($request->only(['fields', 'supersedes', 'reason', 'password', 'reviewed']), [
            'fields' => ['required', 'array:'.implode(',', array_keys(ClinicalDocuments::FIELDS[$kind]))],
            'supersedes' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'required_with:supersedes', 'string', 'max:500'],
            'password' => ['required', 'string', new PasswordByteLimit],
            'reviewed' => ['accepted'],
        ] + $documents->rules($kind));
        if ($validator->fails() || ! Hash::check((string) $request->input('password'), $request->user()->password)) {
            $message = 'Complete the required fields, confirm review, and enter your current password.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['document' => $message]);
        }
        $data = $validator->validated();
        $id = $documents->create($request->user(), $consultation, $kind, $data['fields'], isset($data['supersedes']) ? (int) $data['supersedes'] : null, $data['reason'] ?? null);
        $url = route('consultations.document.show', [$consultation, $id]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Reviewed test draft saved.', 'url' => $url, 'label' => ConsultationWorkflow::DOCUMENTS[$kind]]);
        }

        return redirect()->to($url)->with('status', 'Reviewed test draft saved.');
    }

    public function pdf(Request $request, ClinicalDocuments $documents, ClinicalDocumentPdf $renderer, int $consultation, int $document): Response
    {
        $data = $documents->read($request->user(), $consultation, $document, 'pdf_viewed');
        $pdf = $renderer->render($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sinichi-test-document-'.$document.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }
}

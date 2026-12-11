<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Models\ConsultationDocument;
use App\Services\ConsultationWorkflow;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class ClinicalDocumentController extends Controller
{
    public function store(Request $request, int $consultation): RedirectResponse|JsonResponse
    {
        $kind = $request->input('kind');
        abort_unless(is_string($kind) && isset(ConsultationDocument::FIELDS[$kind]), 422);
        $validator = Validator::make($request->only(['fields', 'supersedes', 'reason', 'password', 'reviewed']), [
            'fields' => ['required', 'array:'.implode(',', array_keys(ConsultationDocument::FIELDS[$kind]))],
            'supersedes' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'required_with:supersedes', 'string', 'max:500'],
            'password' => ['required', 'string', self::passwordByteLimit()],
            'reviewed' => ['accepted'],
        ] + ConsultationDocument::rules($kind));
        if ($validator->fails() || ! Hash::check((string) $request->input('password'), $request->user()->password)) {
            $message = 'Complete the required fields, confirm review, and enter your current password.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['document' => $message]);
        }
        $data = $validator->validated();
        $id = ConsultationDocument::createReviewedDraft($request->user(), $consultation, $kind, $data['fields'], isset($data['supersedes']) ? (int) $data['supersedes'] : null, $data['reason'] ?? null);
        $url = route('consultations.document.show', [$consultation, $id]);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Reviewed test draft saved.', 'url' => $url, 'label' => ConsultationWorkflow::DOCUMENTS[$kind]]);
        }

        return redirect()->to($url)->with('status', 'Reviewed test draft saved.');
    }

    public function pdf(Request $request, int $consultation, int $document): Response
    {
        $data = ConsultationDocument::readForParticipant($request->user(), $consultation, $document, 'pdf_viewed');
        $pdf = $this->renderPdf($data);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sinichi-test-document-'.$document.'.pdf"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function renderPdf(array $data): string
    {
        // Only the fixed, escaped template is rendered; no user-provided markup,
        // URLs, attachments, scripts, images or filesystem resource paths.
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $options->setChroot(base_path('vendor/dompdf/dompdf'));
        $pdf = new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('sinichi::consultations.document-pdf', $data)->render(), 'UTF-8');
        $pdf->render();
        $pdf->addInfo('Title', 'Sinichi fictional clinical document draft');

        return $pdf->output();
    }
}

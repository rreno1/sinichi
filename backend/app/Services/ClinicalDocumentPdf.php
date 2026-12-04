<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class ClinicalDocumentPdf
{
    public function render(array $data): string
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

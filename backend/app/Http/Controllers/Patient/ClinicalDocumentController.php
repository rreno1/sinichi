<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Services\ClinicalAudit;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ClinicalDocumentController extends Controller{
    public function index(Request $r,int $id,ClinicalAudit $audit){
        return DB::transaction(function()use($r,$id,$audit){
            $e=$r->user()->encounters()->whereKey($id)->whereIn('status',['consulting','completed'])->firstOrFail();
            $note=$e->clinicalNote()->where('status','attested')->firstOrFail();
            $audit->record($r->user()->id,$r->user()->id,$id,'patient_documents_viewed',$note->version);
            return response()->json(['documents'=>$e->clinicalDocuments()->with('voidRecord')->latest('id')->limit(100)->get()->map->presentation(),
                'summary_amendments'=>$note->amendments()->where('field','patient_summary')->orderBy('id')->get(['id','correction','attested_at']),'prototype_only'=>true]);
        });
    }
    public function pdf(Request $r, int $id, int $document, ClinicalAudit $audit){
        [$doc, $version] = DB::transaction(function()use($r,$id,$document){
            $encounter=$r->user()->encounters()->whereKey($id)->whereIn('status',['consulting','completed'])->lockForUpdate()->firstOrFail();
            $note=$encounter->clinicalNote()->where('status','attested')->firstOrFail();
            $doc=$encounter->clinicalDocuments()->whereKey($document)->whereDoesntHave('voidRecord')->firstOrFail();
            return [$doc, $note->version];
        });

        $options=new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');
        $pdf=new Dompdf($options);
        $pdf->setPaper('A4');
        $pdf->loadHtml(view('clinical.patient-document', ['document'=>$doc])->render(), 'UTF-8');
        $pdf->render();
        $bytes=$pdf->output();
        $audit->record($r->user()->id,$r->user()->id,$id,'patient_document_pdf_viewed',$version);
        return response($bytes, 200, [
            'Content-Type'=>'application/pdf',
            'Content-Disposition'=>'inline; filename="sinichi-medical-document.pdf"',
            'Cross-Origin-Resource-Policy'=>'same-origin',
        ]);
    }
}

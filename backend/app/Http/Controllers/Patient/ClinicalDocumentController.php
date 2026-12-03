<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Services\ClinicalAudit;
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
}

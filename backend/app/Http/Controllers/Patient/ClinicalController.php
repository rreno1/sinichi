<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Services\{ClinicalAudit,DispatchService};
use Illuminate\Http\Request;
class ClinicalController extends Controller{
    public function consent(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $r->validate(['accepted'=>'accepted','notice_version'=>'required|in:telehealth-demo-v1']);
        return $dispatch->transaction(function()use($r,$id,$dispatch,$audit){
            $dispatch->sweep();
            $e=$r->user()->encounters()->whereKey($id)->whereIn('status',['reserved','consulting'])->firstOrFail();
            $consent=$e->consultationConsent()->firstOrCreate([],['user_id'=>$r->user()->id,'notice_version'=>'telehealth-demo-v1','accepted_at'=>now()]);
            if($consent->wasRecentlyCreated)$audit->record($r->user()->id,$r->user()->id,$id,'consent_recorded');
            return response()->json(['accepted_at'=>$consent->accepted_at]);
        });
    }
    public function show(Request $r,int $id,ClinicalAudit $audit){
        return \Illuminate\Support\Facades\DB::transaction(function()use($r,$id,$audit){
            $e=$r->user()->encounters()->findOrFail($id);
            $note=$e->clinicalNote()->where('status','attested')->first();
            if($note)$audit->record($r->user()->id,$r->user()->id,$id,'summary_viewed',$note->version);
            return response()->json(['summary'=>$note?->summary(),'consented_at'=>$e->consultationConsent?->accepted_at]);
        });
    }
}

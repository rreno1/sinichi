<?php
namespace App\Http\Controllers\Doctor;
use App\Http\Controllers\Controller;
use App\Models\{ClinicalNote,Encounter};
use App\Services\{ClinicalAudit,DispatchService};
use Illuminate\Http\Request;

class ClinicalController extends Controller{
    private function encounter(Request $r,int $id,bool $write=true):Encounter{
        abort_unless($r->user()->doctorAvailability()->whereNotNull('credential_reviewed_at')->exists(),403,'Credential review required.');
        $e=Encounter::whereKey($id)->where('doctor_id',$r->user()->id)->whereIn('status',$write?['reserved','consulting']:['reserved','consulting','completed'])->firstOrFail();
        // A reservation is temporary; no access to expired reservations.
        abort_if($e->status==='reserved'&&(!$e->connection_deadline||$e->connection_deadline->isPast()),404);
        return $e;
    }
    public function show(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        return $dispatch->transaction(function()use($r,$id,$dispatch,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id,false);
            $note=$e->clinicalNote;
            $audit->record($r->user()->id,$e->user_id,$id,'clinical_viewed',$note?->version);
            $patient=$e->user;
            $profile=$patient->patientProfile;
            return response()->json(['encounter'=>['id'=>$e->id,'status'=>$e->status,'concern'=>$e->concern,'current_location'=>$e->current_location,'consented_at'=>$e->consultationConsent?->accepted_at],
                'patient'=>['name'=>$patient->name,'birth_date'=>$profile?->birth_date,'health_profile'=>$patient->healthProfile?->only(['allergies','conditions','medications','history','updated_at'])],
                'note'=>$note]);
        });
    }
    public function store(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $rules=['version'=>'required|integer|min:0'];
        foreach(ClinicalNote::FIELDS as $field)$rules[$field]='nullable|string|max:'.(in_array($field,['provider_location','companions'],true)?500:10000);
        $d=$r->validate($rules);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id);
            $note=$e->clinicalNote()->first();
            abort_if($note&&($note->status!=='draft'||(int)$note->doctor_id!==$r->user()->id),409,'Clinical record is locked.');
            abort_unless((int)($note?->version??0)===(int)$d['version'],409,'Clinical draft changed. Reload.');
            $note=$e->clinicalNote()->updateOrCreate([],array_replace($d,['version'=>(int)$d['version']+1,'doctor_id'=>$r->user()->id]));
            $audit->record($r->user()->id,$e->user_id,$id,'clinical_draft_saved',$note->version);
            return response()->json(['note'=>$note]);
        },3);
    }
    public function attest(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $d=$r->validate(['version'=>'required|integer|min:1','password'=>'required|string|max:255|current_password:web','confirmed'=>'accepted']);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id);
            abort_unless($e->status==='consulting'&&$e->consultationConsent()->exists(),409,'An active consultation with recorded consent is required.');
            $note=$e->clinicalNote()->firstOrFail();
            abort_unless($note->status==='draft'&&(int)$note->doctor_id===$r->user()->id&&$note->version===(int)$d['version'],409,'Clinical record changed or is locked.');
            foreach(ClinicalNote::FIELDS as $field)abort_unless(is_string($note->{$field})&&trim($note->{$field})!=='',422,'Complete all required clinical fields before attestation.');
            $note->update(['status'=>'attested','attested_at'=>now(),'version'=>$note->version+1]);
            $audit->record($r->user()->id,$e->user_id,$id,'clinical_attested',$note->version);
            // Prototype attestation is not a legally compliant digital signature and does not create a payable consultation.
            return response()->json(['note'=>$note]);
        },3);
    }
}

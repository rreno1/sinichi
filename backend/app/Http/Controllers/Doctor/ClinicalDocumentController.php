<?php
namespace App\Http\Controllers\Doctor;
use App\Http\Controllers\Controller;
use App\Models\{Encounter,ClinicalNote};
use App\Services\{ClinicalAudit,DispatchService};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
class ClinicalDocumentController extends Controller{
    private function authorized(Request $r,int $id):Encounter{
        abort_unless($r->user()->doctorAvailability()->whereNotNull('credential_reviewed_at')->exists(),403);
        $e=Encounter::whereKey($id)->where('doctor_id',$r->user()->id)->whereIn('status',['consulting','completed'])->firstOrFail();
        abort_unless($e->consultationConsent()->exists()&&$e->clinicalNote()->where('status','attested')->where('doctor_id',$r->user()->id)->exists(),409,'Attested clinical record and consent required.');
        return $e;
    }
    private function confirmation():array{return ['password'=>'required|string|max:255|current_password:web','confirmed'=>'accepted'];}
    public function history(Request $r){
        abort_unless($r->user()->doctorAvailability()->whereNotNull('credential_reviewed_at')->exists(),403);
        return Encounter::where('doctor_id',$r->user()->id)->where('status','completed')->whereHas('clinicalNote',fn($q)=>$q->where('status','attested'))->select('id','status','created_at')->latest('id')->paginate(20);
    }
    public function index(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        return $dispatch->transaction(function()use($r,$id,$audit){
            $e=$this->authorized($r,$id);$note=$e->clinicalNote;
            $audit->record($r->user()->id,$e->user_id,$id,'documents_viewed',$note->version);
            return response()->json(['documents'=>$e->clinicalDocuments()->with('voidRecord')->latest('id')->limit(100)->get()->map->presentation(),
                'amendments'=>$note->amendments()->latest('id')->limit(100)->get(),'note_version'=>$note->version,'prototype_only'=>true]);
        });
    }
    public function store(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $d=$r->validate($this->confirmation()+['request_key'=>'required|uuid','note_version'=>'required|integer|min:1','kind'=>'required|in:prescription,referral',
            'items'=>'required_if:kind,prescription|prohibited_unless:kind,prescription|array|min:1|max:10',
            'items.*'=>'required|array:generic_name,strength,form,dose,route,frequency,duration,quantity,instructions',
            'items.*.generic_name'=>'required|string|max:200','items.*.strength'=>'required|string|max:100',
            'items.*.form'=>'required|string|max:100','items.*.dose'=>'required|string|max:150','items.*.route'=>'required|string|max:100',
            'items.*.frequency'=>'required|string|max:200','items.*.duration'=>'required|string|max:150','items.*.quantity'=>'required|string|max:100','items.*.instructions'=>'nullable|string|max:1000',
            'non_controlled_confirmed'=>'required_if:kind,prescription|accepted_if:kind,prescription',
            'destination'=>'required_if:kind,referral|prohibited_unless:kind,referral|nullable|string|max:300',
            'reason'=>'required_if:kind,referral|prohibited_unless:kind,referral|nullable|string|max:3000',
            'urgency'=>'required_if:kind,referral|prohibited_unless:kind,referral|nullable|in:routine,prompt,emergency',
            'instructions'=>'required_if:kind,referral|prohibited_unless:kind,referral|nullable|string|max:3000']);
        return $dispatch->transaction(function()use($r,$id,$d,$audit){
            $e=$this->authorized($r,$id);$note=$e->clinicalNote;
            abort_unless($note->version===(int)$d['note_version'],409,'Clinical record version changed.');
            $payload=$d['kind']==='prescription'?['items'=>$d['items']]:array_intersect_key($d,array_flip(['destination','reason','urgency','instructions']));
            $existing=$e->clinicalDocuments()->where('request_key',$d['request_key'])->first();
            if($existing){abort_unless($existing->kind===$d['kind']&&$existing->payload==$payload,409,'Request key reused with different content.');return response()->json(['document'=>$existing->presentation()]);}
            abort_if($e->clinicalDocuments()->count()>=100,409,'Document limit reached.');
            $license=$r->user()->staffProfile?->professional_registration;
            abort_unless(is_string($license)&&trim($license)!=='',409,'Doctor registration is required.');
            $doc=$e->clinicalDocuments()->create(['doctor_id'=>$r->user()->id,'request_key'=>$d['request_key'],'kind'=>$d['kind'],'payload'=>$payload,
                'issuer_snapshot'=>['name'=>$r->user()->name,'license'=>$license],
                'patient_snapshot'=>['name'=>$e->user->name,'birth_date'=>$e->user->patientProfile?->birth_date],
                'note_version'=>$note->version,'attested_at'=>now()]);
            $audit->record($r->user()->id,$e->user_id,$id,'document_attested',$note->version);
            return response()->json(['document'=>$doc->presentation()],201);
        });
    }
    public function void(Request $r,int $id,int $document,DispatchService $dispatch,ClinicalAudit $audit){
        $d=$r->validate($this->confirmation()+['reason'=>'required|string|max:1000']);
        return $dispatch->transaction(function()use($r,$id,$document,$d,$audit){
            $e=$this->authorized($r,$id);$doc=$e->clinicalDocuments()->whereKey($document)->where('doctor_id',$r->user()->id)->firstOrFail();
            abort_if($doc->voidRecord()->exists(),409,'Document already voided.');
            $doc->voidRecord()->create(['doctor_id'=>$r->user()->id,'reason'=>$d['reason'],'attested_at'=>now()]);
            $audit->record($r->user()->id,$e->user_id,$id,'document_voided',$doc->note_version);
            return response()->json(['document'=>$doc->fresh()->presentation()]);
        });
    }
    public function amend(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $d=$r->validate($this->confirmation()+['request_key'=>'required|uuid','note_version'=>'required|integer|min:1','field'=>['required',Rule::in(ClinicalNote::FIELDS)],'correction'=>'required|string|max:10000','reason'=>'required|string|max:1000']);
        return $dispatch->transaction(function()use($r,$id,$d,$audit){
            $e=$this->authorized($r,$id);$note=$e->clinicalNote;
            abort_unless($note->version===(int)$d['note_version'],409,'Original record version changed.');
            $existing=$note->amendments()->where('request_key',$d['request_key'])->first();
            if($existing){abort_unless($existing->field===$d['field']&&$existing->correction===$d['correction']&&$existing->reason===$d['reason'],409,'Request key reused.');return response()->json(['amendment'=>$existing]);}
            abort_if($note->amendments()->count()>=100,409,'Amendment limit reached.');
            $a=$note->amendments()->create(['doctor_id'=>$r->user()->id,'request_key'=>$d['request_key'],'field'=>$d['field'],'correction'=>$d['correction'],'reason'=>$d['reason'],'original_version'=>$note->version,'attested_at'=>now()]);
            $audit->record($r->user()->id,$e->user_id,$id,'clinical_amended',$note->version);
            return response()->json(['amendment'=>$a],201);
        });
    }
}

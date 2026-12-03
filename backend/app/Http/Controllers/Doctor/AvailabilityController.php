<?php
namespace App\Http\Controllers\Doctor;
use App\Http\Controllers\Controller;
use App\Models\{DoctorAvailability,DoctorShift,Encounter};
use App\Services\DispatchService;
use Illuminate\Http\Request;
class AvailabilityController extends Controller {
    public function status(Request $r){
        return $this->snapshot($r->user()->id);
    }
    private function snapshot(int $id){
        $availability=DoctorAvailability::find($id);
        $e=Encounter::where('doctor_id',$id)->whereIn('status',['offered','reserved','consulting'])->first(['id','status','offer_expires_at','connection_deadline','doctor_fee_centavos']);
        return response()->json(['online'=>(bool)($availability?->online&&$availability?->heartbeat_at?->gte(now()->subSeconds(45))),'credential_reviewed'=>(bool)$availability?->credential_reviewed_at,
            'encounter'=>$e?($e->only(['id','status','offer_expires_at','connection_deadline','doctor_fee_centavos'])+['video_state'=>$e->videoRoom()->value('state'),'payment_ready'=>app(\App\Services\FinancialService::class)->ready($e)]):null]);
    }
    public function heartbeat(Request $r,DispatchService $dispatch){
        return $dispatch->transaction(function()use($r,$dispatch){
            $id=$r->user()->id;
            $availability=DoctorAvailability::firstOrCreate(['doctor_id'=>$id]);
            if($availability->online&&$availability->heartbeat_at?->lt(now()->subSeconds(45)))$availability->update(['online'=>false]);
            if($availability->online)$availability->update(['heartbeat_at'=>now()]);
            $dispatch->sweep();
            return $this->snapshot($id);
        });
    }
    public function update(Request $r,DispatchService $dispatch){
        $data=$r->validate(['online'=>'required|boolean']);
        return $dispatch->transaction(function()use($r,$data,$dispatch){
            $id=$r->user()->id;
            $availability=DoctorAvailability::firstOrCreate(['doctor_id'=>$id]);
            if($data['online']){
                abort_unless($availability->credential_reviewed_at,403,'Credential review required.');
                abort_unless(DoctorShift::where('doctor_id',$id)->where('starts_at','<=',now())->where('ends_at','>=',now()->addMinutes(5))->exists(),409,'No current scheduled shift.');
            }
            $availability->update(['online'=>$data['online'],'heartbeat_at'=>now()]);
            if(!$data['online'])Encounter::where('doctor_id',$id)->where('status','offered')->update(['status'=>'queued','doctor_id'=>null,'doctor_shift_id'=>null,'offer_expires_at'=>null,'doctor_fee_centavos'=>null]);
            $dispatch->sweep();
            return response()->json(['online'=>$availability->fresh()->online]);
        });
    }
    public function respond(Request $r,int $id,DispatchService $dispatch){
        $data=$r->validate(['accept'=>'required|boolean']);
        $result=$dispatch->transaction(function()use($r,$id,$data,$dispatch){
            $dispatch->sweep();
            $e=Encounter::whereKey($id)->where('doctor_id',$r->user()->id)->where('status','offered')->first();
            if(!$e)return null;
            if($data['accept']){
                $shift=DoctorShift::find($e->doctor_shift_id);
                $a=DoctorAvailability::find($r->user()->id);
                if(!$a?->online||!$a->heartbeat_at||$a->heartbeat_at->lt(now()->subSeconds(45))||!$a->credential_reviewed_at||!$shift||$shift->ends_at->lte(now()))return null;
                $e->forceFill(['status'=>'reserved','accepted_at'=>now(),'offer_expires_at'=>null])->save();
            }else{
                DoctorAvailability::where('doctor_id',$r->user()->id)->update(['online'=>false]);
                $e->forceFill(['status'=>'queued','doctor_id'=>null,'doctor_shift_id'=>null,'doctor_fee_centavos'=>null,'offer_expires_at'=>null])->save();
                $dispatch->sweep();
            }
            return $e->fresh()->only(['id','status','connection_deadline']);
        });
        abort_if(!$result,409,'Offer expired or unavailable.');
        return response()->json($result);
    }
}

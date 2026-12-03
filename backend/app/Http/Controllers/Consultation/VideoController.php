<?php
namespace App\Http\Controllers\Consultation;
use App\Http\Controllers\Controller;
use App\Models\{Encounter,VideoRoom};
use App\Services\{ClinicalAudit,DispatchService,VideoRoomService};
use Illuminate\Http\Request;
class VideoController extends Controller{
    private function encounter(Request $r,int $id):Encounter{
        $role=$r->user()->role;
        abort_unless(in_array($role,['patient','doctor'],true),403);
        abort_unless($r->hasSession(),419,'Browser session required.');
        $e=Encounter::whereKey($id)->where($role==='patient'?'user_id':'doctor_id',$r->user()->id)->whereIn('status',['reserved','consulting'])->firstOrFail();
        abort_unless($e->user?->account_status==='active'&&$e->user->identityApproved()&&$e->user->healthProfile()->exists(),403);
        abort_unless($e->doctor?->account_status==='active'&&$e->doctor->onboardingComplete()&&$e->doctor->doctorAvailability()->whereNotNull('credential_reviewed_at')->exists(),403);
        abort_unless($e->consultationConsent()->exists(),409,'Patient consultation consent required.');
        abort_unless(app(\App\Services\FinancialService::class)->ready($e),409,'Card authorization or confirmed zero charge required.');
        return $e;
    }
    private function lease(Request $r,string $token):string{return hash_hmac('sha256',$r->session()->getId().'|'.$r->user()->id.'|'.$token,config('app.key'));}
    private function validateToken(Request $r):array{return $r->validate(['token'=>'required|string|regex:/^[a-f0-9]{64}$/D']);}
    public function join(Request $r,int $id,DispatchService $dispatch,VideoRoomService $video,ClinicalAudit $audit){
        $d=$this->validateToken($r);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$video,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id);$role=$r->user()->role;$lease=$this->lease($r,$d['token']);
            $room=$e->videoRoom()->firstOrCreate([],['expires_at'=>now()->addHours(2)]);
            abort_if($room->state==='ended',409,'Call has ended.');
            $field=$role.'_lease';$heartbeat=$role.'_heartbeat';
            if($room->{$field}&&!hash_equals($room->{$field},$lease)){
                abort_if($room->{$heartbeat}?->gt(now()->subSeconds(25)),409,'Another tab is using this call. Close it and retry after 25 seconds.');
                $video->reset($room);
            }
            if(!$room->{$field}||!hash_equals($room->{$field},$lease))$audit->record($r->user()->id,$e->user_id,$id,'video_joined');
            $room->fill([$field=>$lease,$heartbeat=>now()])->save();
            return response()->json($video->snapshot($room,$role)+['ice'=>$video->ice($id)]);
        });
    }
    public function sync(Request $r,int $id,DispatchService $dispatch,VideoRoomService $video,ClinicalAudit $audit){
        $d=$r->validate(['token'=>'required|string|regex:/^[a-f0-9]{64}$/D','generation'=>'required|integer|min:1','connected'=>'required|boolean','sdp'=>'nullable|string|max:65536','restart'=>'sometimes|boolean']);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$video,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id);$role=$r->user()->role;
            $room=$e->videoRoom()->firstOrFail();
            if($room->state==='ended')return response()->json($video->snapshot($room,$role));
            abort_unless($room->{$role.'_lease'}&&hash_equals($room->{$role.'_lease'},$this->lease($r,$d['token'])),403,'Call lease invalid.');
            $room->{$role.'_heartbeat'}=now();
            if($room->generation===(int)$d['generation']){
                if(!empty($d['restart'])){
                    $video->reset($room);$audit->record($r->user()->id,$e->user_id,$id,'video_restarted');
                }else{
                    if(!empty($d['sdp'])){
                        $field=$role==='patient'?'offer':'answer';
                        abort_unless(str_starts_with($d['sdp'],'v=0')&&($field==='offer'||$room->offer),422,'Invalid signaling state.');
                        abort_if($room->{$field}&&!hash_equals($room->{$field},$d['sdp']),409,'Signal already set; restart the connection.');
                        $room->{$field}=$d['sdp'];
                    }
                    $room->{$role.'_connected'}=(bool)$d['connected']&&$room->offer&&$room->answer;
                    if($room->patient_connected&&$room->doctor_connected){
                        if(!$room->connected_at){
                            $room->connected_at=now();$e->forceFill(['status'=>'consulting'])->save();
                            $audit->record($r->user()->id,$e->user_id,$id,'video_connected_reported');
                        }
                        $room->state='connected';
                        // Once both peers report connection, delete signaling payloads only on end/restart.
                    }
                }
            }
            $room->save();
            return response()->json($video->snapshot($room,$role));
        });
    }
    public function end(Request $r,int $id,DispatchService $dispatch,VideoRoomService $video,ClinicalAudit $audit){
        $d=$this->validateToken($r);
        return $dispatch->transaction(function()use($r,$id,$d,$dispatch,$video,$audit){
            $e=$this->encounter($r,$id);$role=$r->user()->role;$room=$e->videoRoom()->firstOrFail();
            abort_unless($room->{$role.'_lease'}&&hash_equals($room->{$role.'_lease'},$this->lease($r,$d['token'])),403);
            $video->end($room,'participant_ended');$audit->record($r->user()->id,$e->user_id,$id,'video_ended');
            $dispatch->sweep();
            return response()->json(['state'=>'ended']);
        });
    }
    public function complete(Request $r,int $id,DispatchService $dispatch,ClinicalAudit $audit){
        $r->validate(['confirmed'=>'accepted']);
        return $dispatch->transaction(function()use($r,$id,$dispatch,$audit){
            $dispatch->sweep();$e=$this->encounter($r,$id);
            abort_unless($r->user()->role==='doctor'&&$e->status==='consulting',403);
            abort_unless($e->videoRoom()->where('state','ended')->where('end_reason','participant_ended')->whereNotNull('connected_at')->exists()&&$e->clinicalNote()->where('status','attested')->exists(),409,'End the call and attest the clinical record before completing.');
            $e->forceFill(['status'=>'completed'])->save();
            app(\App\Services\FinancialService::class)->onCompletion($e,$r->user()->id);
            $audit->record($r->user()->id,$e->user_id,$id,'prototype_completed');
            // No financial settlement or evidence of billable care is established by client-reported media state.
            return response()->json(['status'=>'completed','payment_collected'=>false]);
        });
    }
}

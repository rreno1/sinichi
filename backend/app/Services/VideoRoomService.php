<?php
namespace App\Services;
use App\Models\{Encounter,VideoRoom};
class VideoRoomService{
    public function reset(VideoRoom $room):void{
        $room->fill(['generation'=>$room->generation+1,'state'=>'waiting','offer'=>null,'answer'=>null,'patient_connected'=>false,'doctor_connected'=>false]);
    }
    public function end(VideoRoom $room,string $reason):void{
        if($room->state==='ended')return;
        $room->fill(['state'=>'ended','ended_at'=>now(),'end_reason'=>$reason,'offer'=>null,'answer'=>null,'patient_lease'=>null,'doctor_lease'=>null,'patient_connected'=>false,'doctor_connected'=>false])->save();
        $e=$room->encounter;
        if($e->status==='reserved')$e->forceFill(['status'=>'cancelled'])->save();
        elseif($e->status==='consulting'&&$reason!=='participant_ended')$e->forceFill(['status'=>'interrupted'])->save();
    }
    public function sweep():void{
        VideoRoom::where('state','!=','ended')->where(function($q){
            $q->where('expires_at','<=',now())
              ->orWhereHas('encounter',function($e){
                  $e->whereNotIn('status',['reserved','consulting'])
                    ->orWhereDoesntHave('doctor',function($d){
                        $d->where('account_status','active')->whereHas('doctorAvailability',fn($a)=>$a->whereNotNull('credential_reviewed_at'));
                    })
                    ->orWhereDoesntHave('user',function($u){
                        $u->where('account_status','active')->whereHas('identityVerification',fn($v)=>$v->where('status','approved'));
                    });
              })
              ->orWhere(function($x){
                  $x->whereNotNull('connected_at')->where(function($s){
                      $s->where('patient_heartbeat','<=',now()->subSeconds(90))->orWhere('doctor_heartbeat','<=',now()->subSeconds(90));
                  });
              });
        })->with('encounter')->chunkById(50,function($rooms){foreach($rooms as $room)$this->end($room,'timeout_or_unavailable');});
    }
    public function ice(int $id):array{
        $url=config('video.turn_url');$secret=config('video.turn_secret');
        if(!$url&&!$secret)return ['iceServers'=>[],'iceTransportPolicy'=>'all'];
        abort_unless(is_string($url)&&preg_match('/^turns?:[^\s]+$/D',$url)&&is_string($secret)&&strlen($secret)>=32,503,'Video relay configuration unavailable.');
        $username=(now()->addHours(3)->timestamp).':sinichi-'.$id;
        return ['iceServers'=>[['urls'=>[$url],'username'=>$username,'credential'=>base64_encode(hash_hmac('sha1',$username,$secret,true))]],'iceTransportPolicy'=>'relay'];
    }
    public function snapshot(VideoRoom $room,string $role):array{
        $peer=$role==='patient'?'doctor':'patient';
        return ['generation'=>$room->generation,'state'=>$room->state,'peer_ready'=>(bool)($room->{$peer.'_lease'}&&$room->{$peer.'_heartbeat'}?->gt(now()->subSeconds(25))),
            'offer'=>$role==='doctor'?$room->offer:null,'answer'=>$role==='patient'?$room->answer:null,
            'connected_at'=>$room->connected_at,'end_reason'=>$room->end_reason];
    }
}

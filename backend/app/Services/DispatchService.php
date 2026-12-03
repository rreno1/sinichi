<?php
namespace App\Services;
use App\Models\{DoctorAvailability,DoctorShift,Encounter};
use Illuminate\Support\Facades\DB;

class DispatchService {
    public function transaction(callable $action): mixed {
        return DB::transaction(function() use($action){
            if(DB::table('dispatch_locks')->where('id',1)->increment('revision')!==1)throw new \RuntimeException('Dispatch lock unavailable.');
            return $action();
        },3);
    }
    public function eligibleShifts(){
        return DoctorShift::query()->where('starts_at','<=',now())->where('ends_at','>=',now()->addMinutes(5))
            ->whereHas('doctor',fn($q)=>$q->where('role','doctor')->where('account_status','active')
                ->whereHas('staffProfile')->whereHas('doctorAvailability',fn($a)=>$a->where('online',true)
                    ->whereNotNull('credential_reviewed_at')->where('heartbeat_at','>=',now()->subSeconds(45))))
            ->whereNotIn('doctor_id',Encounter::whereIn('status',['offered','reserved','consulting'])->whereNotNull('doctor_id')->select('doctor_id'));
    }
    public function sweep():void{
        // Unconnected reservations expire; release their simulated authorization in the same transaction.
        Encounter::whereIn('status',['queued','offered','reserved'])->where('connection_deadline','<=',now())
            ->update(['status'=>'expired','offer_expires_at'=>null]);
        Encounter::whereIn('status',['reserved','consulting'])->whereDoesntHave('doctor',fn($q)=>$q->where('account_status','active'))->update(['status'=>'interrupted']);
        // Video expiry may cancel encounters, and authorization expiry may interrupt rooms.
        $video=app(VideoRoomService::class);
        $video->sweep();
        if(app(FinancialService::class)->sweep())$video->sweep();
        foreach(Encounter::where('status','offered')->where('offer_expires_at','<=',now())->select('id','doctor_id')->lazyById(100) as $e){
            DoctorAvailability::where('doctor_id',$e->doctor_id)->update(['online'=>false]);
            $e->forceFill(['status'=>'queued','doctor_id'=>null,'doctor_shift_id'=>null,'offer_expires_at'=>null,'doctor_fee_centavos'=>null])->save();
        }
        while(true){
            // Bounded FIFO batches: successful offers leave the queued result set.
            $batch=Encounter::where('status','queued')->where('service','telehealth')->where('connection_deadline','>',now())->oldest()->orderBy('id')->limit(50)->get(['id','connection_deadline']);
            if($batch->isEmpty())break;
            foreach($batch as $e){
            $shift=$this->eligibleShifts()->orderBy('starts_at')->orderBy('id')->first();
            if(!$shift)return;
            $e->forceFill(['status'=>'offered','doctor_id'=>$shift->doctor_id,'doctor_shift_id'=>$shift->id,'doctor_fee_centavos'=>$shift->fee_centavos,'offer_expires_at'=>now()->addSeconds(30)->min($e->connection_deadline)])->save();
            }
        }
    }
    public function tick():void{$this->transaction(fn()=>$this->sweep());}
}

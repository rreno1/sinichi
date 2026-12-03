<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DoctorEarning extends Model{
    protected $fillable=['doctor_id','doctor_shift_id','amount_centavos','earned_at'];
    protected function casts():array{return ['amount_centavos'=>'integer','earned_at'=>'datetime'];}
    public function payout(){return $this->hasOne(DemoPayout::class);}
    public function encounter(){return $this->belongsTo(Encounter::class);}
    public function summary():array{return $this->only(['id','encounter_id','doctor_id','amount_centavos','earned_at'])+['status'=>$this->payout?'demo_paid':'pending_review','demo_only'=>true];}
}

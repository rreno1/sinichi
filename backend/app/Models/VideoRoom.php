<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class VideoRoom extends Model{
    protected $fillable=['state','generation','patient_lease','doctor_lease','patient_heartbeat','doctor_heartbeat','patient_connected','doctor_connected','offer','answer','connected_at','ended_at','end_reason','expires_at'];
    protected $hidden=['patient_lease','doctor_lease','offer','answer'];
    protected function casts():array{return ['generation'=>'integer','patient_connected'=>'boolean','doctor_connected'=>'boolean','patient_heartbeat'=>'datetime','doctor_heartbeat'=>'datetime','connected_at'=>'datetime','ended_at'=>'datetime','expires_at'=>'datetime','offer'=>'encrypted','answer'=>'encrypted'];}
    public function encounter(){return $this->belongsTo(Encounter::class);}
}

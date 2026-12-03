<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DoctorAvailability extends Model {
    protected $primaryKey='doctor_id';
    public $incrementing=false;
    protected $fillable=['doctor_id','online','heartbeat_at','credential_reviewed_at','reviewed_by'];
    protected function casts():array{return ['online'=>'boolean','heartbeat_at'=>'datetime','credential_reviewed_at'=>'datetime'];}
}

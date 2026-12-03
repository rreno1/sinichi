<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class IdentityVerification extends Model{
    use HasFactory;
    protected $fillable=['coverage_id','id_type','status','version','reviewed_by','reviewed_at','reason','membership_reference','acknowledged_at'];
    protected $hidden=['membership_reference'];
    protected function casts():array{return ['membership_reference'=>'encrypted','reviewed_at'=>'datetime','acknowledged_at'=>'datetime','version'=>'integer'];}
    public function user(){return $this->belongsTo(User::class);}
    public function coverage(){return $this->belongsTo(Coverage::class);}
    public function evidence(){return $this->hasOne(IdentityEvidence::class);}
    public function audit(?int $actor,string $action):void{\Illuminate\Support\Facades\DB::table('identity_audit_logs')->insert(['identity_verification_id'=>$this->id,'actor_id'=>$actor,'action'=>$action,'version'=>$this->version,'created_at'=>now()]);}
    public function summary():array{return $this->only(['id','status','id_type','version','reason','reviewed_at','created_at','updated_at']);}
}

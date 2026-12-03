<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalDocument extends Model{
    protected $fillable=['doctor_id','request_key','kind','payload','issuer_snapshot','patient_snapshot','note_version','attested_at'];
    protected $hidden=['request_key'];
    protected function casts():array{return ['payload'=>'encrypted:array','issuer_snapshot'=>'encrypted:array','patient_snapshot'=>'encrypted:array','attested_at'=>'datetime','note_version'=>'integer'];}
    public function voidRecord(){return $this->hasOne(ClinicalDocumentVoid::class);}
    public function presentation():array{return $this->only(['id','kind','payload','issuer_snapshot','patient_snapshot','attested_at','note_version'])+['voided'=>(bool)$this->voidRecord,'void_reason'=>$this->voidRecord?->reason,'voided_at'=>$this->voidRecord?->attested_at,'prototype_only'=>true];}
}

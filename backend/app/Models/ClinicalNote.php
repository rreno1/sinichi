<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalNote extends Model{
    public const FIELDS=['subjective','objective','assessment','plan','provider_location','companions','remote_limitations','patient_summary'];
    protected $fillable=['doctor_id','status','version','attested_at',...self::FIELDS];
    protected function casts():array{return array_fill_keys(self::FIELDS,'encrypted')+['version'=>'integer','attested_at'=>'datetime'];}
    public function amendments(){return $this->hasMany(ClinicalNoteAmendment::class);}
    public function summary():array{return $this->only(['patient_summary','attested_at','status']);}
}

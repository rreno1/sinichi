<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalNoteAmendment extends Model{
    protected $fillable=['doctor_id','request_key','field','correction','reason','original_version','attested_at'];
    protected $hidden=['request_key'];
    protected function casts():array{return ['correction'=>'encrypted','reason'=>'encrypted','attested_at'=>'datetime','original_version'=>'integer'];}
}

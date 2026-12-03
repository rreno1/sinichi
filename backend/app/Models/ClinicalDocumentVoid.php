<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ClinicalDocumentVoid extends Model{
    protected $fillable=['doctor_id','reason','attested_at'];
    protected function casts():array{return ['reason'=>'encrypted','attested_at'=>'datetime'];}
}

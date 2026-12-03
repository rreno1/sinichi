<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ConsultationConsent extends Model{
    protected $fillable=['user_id','notice_version','accepted_at'];
    protected function casts():array{return ['accepted_at'=>'datetime'];}
}

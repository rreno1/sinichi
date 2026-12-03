<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class IdentityEvidence extends Model {
    protected $table='identity_evidence';
    protected $fillable=['card','selfie'];
    protected $hidden=['card','selfie'];
    protected function casts():array{return ['card'=>'encrypted','selfie'=>'encrypted'];}
}

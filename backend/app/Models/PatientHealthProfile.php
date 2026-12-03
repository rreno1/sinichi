<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class PatientHealthProfile extends Model{
    use HasFactory;
    protected $fillable=['allergies','conditions','medications','history','version'];
    protected function casts():array{return ['allergies'=>'encrypted','conditions'=>'encrypted','medications'=>'encrypted','history'=>'encrypted','version'=>'integer'];}
}

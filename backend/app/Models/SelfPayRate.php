<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class SelfPayRate extends Model{
    use HasFactory;
    protected $fillable=['amount_centavos','created_by'];
    protected function casts():array{return ['amount_centavos'=>'integer'];}
}

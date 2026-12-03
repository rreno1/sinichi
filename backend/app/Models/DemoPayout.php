<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DemoPayout extends Model{
    protected $fillable=['actor_id','amount_centavos','reference','simulated_at'];
    protected function casts():array{return ['amount_centavos'=>'integer','simulated_at'=>'datetime'];}
}

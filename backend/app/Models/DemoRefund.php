<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DemoRefund extends Model{
    protected $fillable=['actor_id','amount_centavos','reason','simulated_at'];
    protected $hidden=['reason'];
    protected function casts():array{return ['amount_centavos'=>'integer','reason'=>'encrypted','simulated_at'=>'datetime'];}
}

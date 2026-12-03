<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DemoPayment extends Model{
    protected $fillable=['reference','amount_centavos','accepted_at','simulated_at'];
    protected function casts():array{return ['amount_centavos'=>'integer','accepted_at'=>'datetime','simulated_at'=>'datetime'];}
    public function refund(){return $this->hasOne(DemoRefund::class);}
}

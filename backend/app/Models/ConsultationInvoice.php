<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ConsultationInvoice extends Model{
    protected $fillable=['basis','amount_centavos','currency','self_pay_rate_id','billing_rule_id','draft_version','finalized_at','finalized_by'];
    protected function casts():array{return ['amount_centavos'=>'integer','draft_version'=>'integer','finalized_at'=>'datetime'];}
    public function authorization(){return $this->hasOne(DemoCardAuthorization::class);}
    public function encounter(){return $this->belongsTo(Encounter::class);}
    public function payment(){return $this->hasOne(DemoPayment::class);}
    public function summary():array{
        $p=$this->payment;$a=$this->authorization;
        return $this->only(['id','basis','amount_centavos','currency','finalized_at'])+['status'=>$this->amount_centavos===0?'no_charge':($p?($p->refund?'demo_refunded':'demo_paid'):($a?'demo_'.$a->status:'unpaid')),'network'=>$a?->network,'authorization_expires_at'=>$a?->expires_at,'demo_only'=>true];
    }
}

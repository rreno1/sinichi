<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DemoCardAuthorization extends Model{
    protected $fillable=['reference','network','amount_centavos','status','authorized_at','expires_at','captured_at','released_at','release_reason'];
    protected function casts():array{return ['amount_centavos'=>'integer','authorized_at'=>'datetime','expires_at'=>'datetime','captured_at'=>'datetime','released_at'=>'datetime'];}
    public function invoice(){return $this->belongsTo(ConsultationInvoice::class,'consultation_invoice_id');}
}

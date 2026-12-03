<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BillingDraft extends Model {
    protected $fillable=['billing_rule_id','reviewed_by','eligibility','eligibility_reference','benefit_date','prior_copay_centavos','estimated_charge_centavos','version'];
    protected $hidden=['eligibility_reference'];
    protected function casts():array{return ['eligibility_reference'=>'encrypted','prior_copay_centavos'=>'integer','estimated_charge_centavos'=>'integer','version'=>'integer'];}
    public function rule(){return $this->belongsTo(BillingRule::class,'billing_rule_id');}
    public function patientSummary():array{return $this->only(['eligibility','benefit_date','estimated_charge_centavos','updated_at']);}
}

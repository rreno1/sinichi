<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class BillingRule extends Model {
    use HasFactory;
    protected $fillable=['clinic_code','clinic_name','provider_type','effective_from','review_due_on','approved_copay_centavos','annual_cap_centavos','source_url','issuance','partner_reference','created_by'];
    protected $hidden=['partner_reference'];
    protected function casts():array{return ['partner_reference'=>'encrypted','approved_copay_centavos'=>'integer','annual_cap_centavos'=>'integer'];}
}

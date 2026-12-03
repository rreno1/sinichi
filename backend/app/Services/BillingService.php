<?php
namespace App\Services;
use App\Models\BillingRule;
use App\Models\Encounter;
use Illuminate\Support\Facades\DB;
class BillingService {
    public function currentRule(string $clinic,string $date):?BillingRule{
        $rule=BillingRule::where('clinic_code',$clinic)->where('effective_from','<=',$date)->latest('effective_from')->first();
        return $rule && $rule->review_due_on >= $date && $rule->review_due_on >= now('Asia/Manila')->toDateString() ? $rule:null;
    }
    public function estimate(BillingRule $rule,int $prior):int{
        abort_if($prior<0,422,'Prior co-payments cannot be negative.');
        if($rule->provider_type==='public')return 0;
        abort_unless($rule->provider_type==='private',422,'Unsupported provider type.');
        return min($rule->approved_copay_centavos,max(0,$rule->annual_cap_centavos-$prior));
    }
    public function audit(Encounter $e,int $actor,string $action,?int $version=null,?array $snapshot=null):void{
        DB::table('billing_audit_logs')->insert(['encounter_id'=>$e->id,'actor_id'=>$actor,'action'=>$action,'version'=>$version,'snapshot'=>$snapshot?json_encode($snapshot,JSON_THROW_ON_ERROR):null,'created_at'=>now()]);
    }
}

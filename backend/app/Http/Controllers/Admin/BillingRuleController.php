<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\BillingRule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class BillingRuleController extends Controller {
    public function index(){return BillingRule::latest('id')->paginate(20);}
    public function store(Request $r){
        $d=$r->validate([
            'clinic_code'=>'required|alpha_dash:ascii|max:80','clinic_name'=>'required|string|max:150',
            'provider_type'=>['required',Rule::in(['public','private'])],
            'effective_from'=>'required|date_format:Y-m-d','review_due_on'=>'required|date_format:Y-m-d|after_or_equal:effective_from',
            'approved_copay_centavos'=>'required|integer|min:0|max:90000','annual_cap_centavos'=>'required|integer|min:0|max:90000',
            'source_url'=>'required|url:https|max:500','issuance'=>'required|string|max:150','partner_reference'=>'required|string|max:150',
            'confirmed'=>'accepted','password'=>'required|string|max:255|current_password:web',
        ]);
        $host=parse_url($d['source_url'],PHP_URL_HOST);
        abort_unless(in_array(strtolower((string)$host),['philhealth.gov.ph','www.philhealth.gov.ph'],true),422,'Use an official PhilHealth source.');
        abort_if($d['review_due_on']>now('Asia/Manila')->addDays(31)->toDateString()||$d['review_due_on']<now('Asia/Manila')->toDateString(),422,'Review must be due within the next 31 days.');
        abort_if($d['approved_copay_centavos']>$d['annual_cap_centavos']||($d['provider_type']==='public'&&((int)$d['approved_copay_centavos']!==0||(int)$d['annual_cap_centavos']!==0)),422,'Invalid covered-service co-payment rule.');
        unset($d['confirmed'],$d['password']);
        return DB::transaction(function()use($d,$r){
            DB::table('dispatch_locks')->where('id',1)->increment('revision');
            abort_if(BillingRule::where('clinic_code',$d['clinic_code'])->where('effective_from','>=',$d['effective_from'])->exists(),409,'New rules must have a later effective date. Existing versions are immutable.');
            return response()->json(BillingRule::create($d+['created_by'=>$r->user()->id]),201);
        },3);
    }
}

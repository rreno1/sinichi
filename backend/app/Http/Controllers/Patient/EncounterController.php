<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Services\DispatchService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EncounterController extends Controller {
    public function capacity(DispatchService $dispatch){
        return response()->json(['available'=>$dispatch->eligibleShifts()->exists(),'target_minutes'=>5]);
    }
    public function careStatus(Request $r,DispatchService $dispatch){
        // One lightweight, patient-scoped polling response; no encrypted clinical fields or count query.
        $query=$r->user()->encounters()->where('service','telehealth');
        $columns=['id','status','billing_status','created_at'];
        $active=(clone $query)->whereIn('status',Encounter::ACTIVE)->latest('id')->first($columns);
        $recent=(clone $query)->latest('created_at')->orderByDesc('id')->limit(20)->get($columns);
        if($active&&!$recent->contains('id',$active->id))$recent->prepend($active);
        return response()->json(['available'=>$active?false:$dispatch->eligibleShifts()->exists(),'encounters'=>$recent->values()]);
    }
    public function quote(){return response()->json(['rate'=>\App\Models\SelfPayRate::latest('id')->first(['id','amount_centavos'])]);}
    public function encounters(Request $r){
        return $r->user()->encounters()->where('service','telehealth')->latest()->orderByDesc('id')->paginate(20,['id','service','status','billing_status','created_at','updated_at']);
    }
    public function requestCare(Request $r,DispatchService $dispatch){
        $data=$r->validate(['service'=>['required',Rule::in(['telehealth'])],'concern'=>'required|string|max:2000','current_location'=>'required|string|max:500',
            'coverage_id'=>['nullable',Rule::exists('coverages','id')->where('user_id',$r->user()->id)->where('payer','philhealth')],
            'self_pay_rate_id'=>'nullable|integer','accept_price'=>'sometimes|accepted','dependent_id'=>'prohibited','assistance_program'=>'prohibited']);
        $result=$dispatch->transaction(function()use($r,$data,$dispatch){
            $dispatch->sweep();
            $user=\App\Models\User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            if(!$user->identityApproved())return ['error'=>'Verified identity required.'];
            $coverageId=$data['coverage_id']??null;$rate=null;
            if($coverageId){
                if(!$user->coverages()->whereKey($coverageId)->where('payer','philhealth')->where('verification_status','verified')->exists())return ['error'=>'Verified PhilHealth membership required.'];
            }else{
                $rate=\App\Models\SelfPayRate::latest('id')->first();
                if(!$rate||!$r->boolean('accept_price')||(int)($data['self_pay_rate_id']??0)!==$rate->id)return ['error'=>'Review and accept the current self-pay price first.'];
            }
            if($r->user()->encounters()->whereIn('status',Encounter::ACTIVE)->exists())return ['error'=>'An active request already exists.'];
            if(!$dispatch->eligibleShifts()->exists())return ['error'=>'No doctor available for immediate matching. Try again later.'];
            unset($data['dependent_id'],$data['assistance_program'],$data['self_pay_rate_id'],$data['accept_price']);
            $e=Encounter::create($data+['user_id'=>$r->user()->id]);
            $e->forceFill(['connection_deadline'=>now()->addMinutes(5),'self_pay_rate_id'=>$rate?->id,'self_pay_centavos'=>$rate?->amount_centavos,'price_accepted_at'=>$rate?now():null,'billing_status'=>$rate?'draft':'pending'])->save();
            $dispatch->sweep();
            return ['encounter'=>$e->fresh()];
        });
        abort_if(isset($result['error']),409,$result['error']??'');
        return response()->json($result['encounter'],201);
    }
    public function cancel(Request $r,int $id,DispatchService $dispatch){
        return $dispatch->transaction(function()use($r,$id,$dispatch){
            $e=$r->user()->encounters()->findOrFail($id);
            abort_unless(in_array($e->status,['queued','offered','reserved'],true),409,'Request cannot be cancelled.');
            $e->forceFill(['status'=>'cancelled','offer_expires_at'=>null])->save();
            $dispatch->sweep();
            return response()->json(['status'=>'cancelled']);
        });
    }
}

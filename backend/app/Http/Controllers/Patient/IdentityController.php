<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\IdentityImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IdentityController extends Controller {
    public function show(Request $r){
        return response()->json(['verification'=>$r->user()->identityVerification()->first()?->summary()]);
    }
    public function store(Request $r,IdentityImageService $images){
        $r->validate(['card'=>'required|file|mimes:jpeg,jpg,png|max:2048','selfie'=>'required|file|mimes:jpeg,jpg,png|max:2048','acknowledgment'=>'accepted','id_type'=>'sometimes|required|in:philhealth,national_id,passport,drivers_license,other_government']);
        $type=$r->input('id_type','philhealth');
        abort_if($type==='philhealth'&&!$r->user()->coverages()->where('payer','philhealth')->exists(),422,'Register PhilHealth first when using that ID.');
        abort_if($r->user()->identityVerification()->whereIn('status',['pending','approved'])->exists(),409,'Verification is already pending or approved.');
        $card=$images->normalize($r->file('card'),'card');
        $selfie=$images->normalize($r->file('selfie'),'selfie');
        abort_if(hash_equals(hash('sha256',$card),hash('sha256',$selfie)),422,'Capture two separate images.');
        return DB::transaction(function()use($r,$card,$selfie,$type){
            $user=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $coverage=$type==='philhealth'?$user->coverages()->where('payer','philhealth')->lockForUpdate()->firstOrFail():null;
            $v=$user->identityVerification()->lockForUpdate()->first();
            abort_if($v && $v->status!=='resubmit',409,'Verification is already pending or approved.');
            if(!$v)$v=$user->identityVerification()->make(['version'=>1]);
            else $v->version++;
            $v->fill(['coverage_id'=>$coverage?->id,'id_type'=>$type,'status'=>'pending','reviewed_by'=>null,'reviewed_at'=>null,'reason'=>null,'membership_reference'=>null,'acknowledged_at'=>now()]);
            $v->save();
            $v->evidence()->updateOrCreate([],['card'=>$card,'selfie'=>$selfie]);
            if($coverage){$coverage->verification_status='unverified';$coverage->save();}
            $v->audit($user->id,'submitted');
            return response()->json(['verification'=>$v->summary()],201);
        },3);
    }
}

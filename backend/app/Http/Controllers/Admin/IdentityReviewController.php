<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{IdentityVerification,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IdentityReviewController extends Controller {
    public function confirm(Request $r){
        abort_unless($r->hasSession(),419,'Browser session required.');
        $r->validate(['password'=>'required|string|max:255|current_password:web']);
        $r->session()->put(['identity_review_user'=>$r->user()->id,'identity_review_until'=>now()->addMinutes(5)->timestamp]);
        return response()->json(['expires_in'=>300]);
    }
    public function lock(Request $r){
        abort_unless($r->hasSession(),419,'Browser session required.');
        $r->session()->forget(['identity_review_user','identity_review_until']);
        return response()->noContent();
    }
    public function index(){
        return IdentityVerification::where('status','pending')->select('id','user_id','status','version','created_at','updated_at')->with('user:id,name')->oldest('updated_at')->paginate(20);
    }
    public function show(Request $r,int $id){
        return DB::transaction(function()use($r,$id){
            $v=IdentityVerification::whereKey($id)->where('status','pending')->lockForUpdate()->firstOrFail();
            $user=$v->user;
            $profile=$user->patientProfile()->firstOrFail();
            $coverage=$v->coverage;
            $v->audit($r->user()->id,'details_viewed');
            return response()->json(['verification'=>$v->summary(),'patient'=>['name'=>$user->name,'birth_date'=>$profile->birth_date,'member_number'=>$coverage?->member_number]]);
        });
    }
    public function image(Request $r,int $id,string $kind){
        $bytes=DB::transaction(function()use($r,$id,$kind){
            $v=IdentityVerification::whereKey($id)->where('status','pending')->lockForUpdate()->firstOrFail();
            $e=$v->evidence()->select('id',$kind)->firstOrFail();
            $bytes=base64_decode($e->{$kind},true);
            abort_if($bytes===false,500,'Evidence unavailable.');
            $v->audit($r->user()->id,$kind.'_viewed');
            return $bytes;
        });
        return response($bytes,200,['Content-Type'=>'image/jpeg','Content-Disposition'=>'inline','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'no-store, private','Content-Security-Policy'=>"default-src 'none'"]);
    }
    public function decide(Request $r,int $id){
        $data=$r->validate(['version'=>'required|integer|min:1','decision'=>['required',Rule::in(['approved','resubmit'])],
            'identity_confirmed'=>'required_if:decision,approved|accepted_if:decision,approved',
            'membership_confirmed'=>'sometimes|boolean',
            'membership_reference'=>'nullable|string|max:150',
            'reason'=>['required_if:decision,resubmit','nullable',Rule::in(['unreadable','details_mismatch','membership_unconfirmed','additional_review'])]]);
        return DB::transaction(function()use($r,$id,$data){
            $owner=IdentityVerification::whereKey($id)->value('user_id');
            abort_unless($owner,404);
            User::whereKey($owner)->lockForUpdate()->firstOrFail();
            $v=IdentityVerification::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless($v->status==='pending'&&$v->version===(int)$data['version'],409,'This submission has changed.');
            $approved=$data['decision']==='approved';
            if($approved&&$v->coverage_id){$r->validate(['membership_confirmed'=>'accepted','membership_reference'=>'required|string|max:150']);}
            $v->update(['status'=>$data['decision'],'reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'reason'=>$approved?null:$data['reason'],'membership_reference'=>$approved&&$v->coverage_id?$data['membership_reference']:null]);
            $coverage=$v->coverage;
            if($coverage){$coverage->verification_status=$approved?'verified':'unverified';$coverage->save();}
            // No raw evidence is needed after a manual decision in this synthetic MVP.
            $v->evidence()->delete();
            $v->audit($r->user()->id,$approved?'approved':'resubmission_requested');
            $v->audit($r->user()->id,'evidence_deleted');
            return response()->json(['verification'=>$v->summary()]);
        },3);
    }
}

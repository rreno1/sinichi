<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Coverage,User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Crypt,DB};
class MembershipReviewController extends Controller{
    public function index(){
        return Coverage::where('payer','philhealth')->where('verification_status','unverified')->whereHas('user',fn($q)=>$q->whereHas('identityVerification',fn($v)=>$v->where('status','approved')))->with('user:id,name')->select('id','user_id','verification_status','created_at')->oldest()->paginate(20);
    }
    public function show(Request $r,int $id){
        $c=Coverage::where('payer','philhealth')->where('verification_status','unverified')->findOrFail($id);
        abort_unless($c->user->identityApproved(),404);
        $c->user->identityVerification()->firstOrFail()->audit($r->user()->id,'membership_viewed');
        return response()->json(['id'=>$c->id,'name'=>$c->user->name,'member_number'=>$c->member_number,'review_version'=>hash_hmac('sha256',$c->getRawOriginal('member_number'),config('app.key'))]);
    }
    public function verify(Request $r,int $id){
        $d=$r->validate(['reference'=>'required|string|max:150','confirmed'=>'accepted','review_version'=>'required|string|size:64']);
        return DB::transaction(function()use($r,$id,$d){
            $owner=Coverage::whereKey($id)->value('user_id');abort_unless($owner,404);
            $u=User::whereKey($owner)->lockForUpdate()->firstOrFail();abort_unless($u->identityApproved(),409,'Identity review required.');
            $c=$u->coverages()->where('payer','philhealth')->where('verification_status','unverified')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(hash_equals(hash_hmac('sha256',$c->getRawOriginal('member_number'),config('app.key')),$d['review_version']),409,'Membership changed. Review again.');
            $c->verification_status='verified';$c->save();
            DB::table('membership_reviews')->insert(['coverage_id'=>$c->id,'reviewed_by'=>$r->user()->id,'reference'=>Crypt::encryptString($d['reference']),'created_at'=>now(),'updated_at'=>now()]);
            $u->identityVerification()->firstOrFail()->audit($r->user()->id,'membership_verified');
            return response()->json(['status'=>'verified']);
        },3);
    }
}

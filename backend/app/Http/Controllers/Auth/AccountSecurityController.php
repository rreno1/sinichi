<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyAccountEmail;
use App\Services\SecuritySession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Log};
use OTPHP\TOTP;
class AccountSecurityController extends Controller{
    public function status(Request $r){return response()->json(['user'=>$r->user()->accountSummary(),'mfa_satisfied'=>$r->hasSession()&&$r->session()->get('mfa_user')===$r->user()->id]);}
    public function resend(Request $r){
        $u=$r->user();
        if($u->email_verified_at)return response()->json(['message'=>'Email already verified.']);
        // The local array mailer is intentional. No verification secret is written to logs or returned by the API.
        abort_if(config('mail.default')==='log',503,'Secure mail delivery is not configured.');
        $token=bin2hex(random_bytes(32));
        DB::transaction(function()use($u,$token){
            User::whereKey($u->id)->lockForUpdate()->firstOrFail();
            DB::table('email_verification_challenges')->updateOrInsert(['user_id'=>$u->id],['token_hash'=>hash('sha256',$token),'expires_at'=>now()->addMinutes(15),'created_at'=>now(),'updated_at'=>now()]);
        });
        try{$u->notify(new VerifyAccountEmail($token));}catch(\Throwable $e){Log::warning('Account verification delivery failed.');}
        return response()->json(['message'=>'If mail delivery is configured, your verification code has been sent.']);
    }
    public function verify(Request $r){
        $d=$r->validate(['code'=>'required|string|regex:/^[a-f0-9]{64}$/D']);
        return DB::transaction(function()use($r,$d){
            $u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $c=DB::table('email_verification_challenges')->where('user_id',$u->id)->lockForUpdate()->first();
            abort_unless($c&&now()->lt(\Illuminate\Support\Carbon::parse($c->expires_at))&&hash_equals($c->token_hash,hash('sha256',$d['code'])),422,'Invalid or expired verification code.');
            $u->forceFill(['email_verified_at'=>now()])->save();
            DB::table('email_verification_challenges')->where('user_id',$u->id)->delete();
            SecuritySession::record($u->id,'email_verified');
            return response()->json(['user'=>$u->accountSummary()]);
        },3);
    }
    public function enroll(Request $r){
        $r->validate(['password'=>'required|string|current_password:web']);
        $u=$r->user();abort_unless($u->email_verified_at&&in_array($u->role,User::STAFF_ROLES,true)&&!$u->mfa_enabled_at,409,'Enrollment unavailable.');
        $otp=TOTP::create();
        $r->session()->put(['mfa_pending_secret'=>$otp->getSecret(),'mfa_pending_until'=>now()->addMinutes(10)->timestamp,'mfa_pending_user'=>$u->id]);
        return response()->json(['secret'=>$otp->getSecret(),'issuer'=>'Sinichi','account'=>$u->email,'period'=>30,'digits'=>6]);
    }
    private function matchingStep(string $secret,string $code,?int $last):?int{
        $otp=TOTP::createFromSecret($secret);$step=intdiv(now()->timestamp,30);
        foreach([$step,$step-1,$step+1] as $candidate){
            if(($last===null||$candidate>$last)&&hash_equals($otp->at($candidate*30),$code))return $candidate;
        }
        return null;
    }
    public function challenge(Request $r){
        $d=$r->validate(['code'=>'required|string|regex:/^[0-9]{6}$/D']);
        $result=DB::transaction(function()use($r,$d){
            $u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_unless($u->email_verified_at&&in_array($u->role,User::STAFF_ROLES,true),403);
            $enrolling=!$u->mfa_enabled_at;
            $secret=$u->mfa_secret;
            if($enrolling){
                abort_unless($r->session()->get('mfa_pending_user')===$u->id&&$r->session()->get('mfa_pending_until',0)>now()->timestamp,409,'Start enrollment again.');
                $secret=$r->session()->get('mfa_pending_secret');
            }
            abort_unless(is_string($secret)&&$secret!=='',409,'Authenticator unavailable.');
            $step=$this->matchingStep($secret,$d['code'],$u->mfa_last_step);
            abort_if($step===null,422,'Invalid or already used authenticator code.');
            $u->forceFill(['mfa_last_step'=>$step,'mfa_secret'=>$secret,'mfa_enabled_at'=>$u->mfa_enabled_at??now()])->save();
            if($enrolling)SecuritySession::revoke($u,$r->session()->getId());
            SecuritySession::record($u->id,$enrolling?'mfa_enrolled':'mfa_verified');
            return $u->fresh();
        },3);
        $r->session()->forget(['mfa_pending_secret','mfa_pending_until','mfa_pending_user']);
        $r->session()->regenerate(true);SecuritySession::bind($r,$result);
        $r->session()->put('mfa_user',$result->id);
        return response()->json(['user'=>$result->accountSummary(),'mfa_satisfied'=>true]);
    }
}

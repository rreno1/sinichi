<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller {
    private function guest(Request $request): void {
        abort_unless($request->hasSession(),419,'Browser session required.');
        abort_if(Auth::guard('web')->check(),409,'Sign out before resetting a password.');
        if(is_string($request->input('email'))) $request->merge(['email'=>strtolower(trim($request->input('email')))]);
    }
    public function forgot(Request $request) {
        $this->guest($request);
        $data=$request->validate(['email'=>'required|email|max:254']);
        try { if(config('mail.default')!=='log') Broker::sendResetLink($data+['account_status'=>'active']); } catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Password reset delivery failed.'); }
        return response()->json(['message'=>'If the account is eligible, a reset link will be sent.']);
    }
    public function reset(Request $request) {
        $this->guest($request);
        $data=$request->validate(['email'=>'required|email|max:254','token'=>'required|string|max:255','password'=>['required','confirmed','max:255',Password::min(12),new \App\Rules\PasswordByteLimit]]);
        $status=DB::transaction(function()use($data){
            User::where('email',$data['email'])->lockForUpdate()->first();
            return Broker::reset($data+['account_status'=>'active'],function(User $user,string $password){
            DB::transaction(function() use($user,$password){
                $user->forceFill(['password'=>$password,'remember_token'=>Str::random(60)])->save();
                \App\Services\SecuritySession::revoke($user);
                \App\Services\SecuritySession::record($user->id,'password_reset');
            });
            event(new PasswordReset($user));
            });
        },3);
        if($status!==Broker::PASSWORD_RESET) throw ValidationException::withMessages(['token'=>['Invalid or expired reset link.']]);
        return response()->json(['message'=>'Password updated. Sign in with your new password.']);
    }
    public function change(Request $request) {
        abort_unless($request->hasSession(),419,'Browser session required.');
        $data=$request->validate(['current_password'=>'required|string|current_password:web','password'=>['required','confirmed','different:current_password','max:255',Password::min(12),new \App\Rules\PasswordByteLimit]]);
        $user=$request->user();
        $updated=DB::transaction(function() use($user,$data,$request){
            $user=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless(\Illuminate\Support\Facades\Hash::check($data['current_password'],$user->password),409,'Password changed. Sign in again.');
            $user->forceFill(['password'=>$data['password'],'remember_token'=>Str::random(60)])->save();
            \App\Services\SecuritySession::revoke($user,$request->session()->getId());
            \App\Services\SecuritySession::record($user->id,'password_changed');
            Broker::deleteToken($user);
            return $user;
        },3);
        $request->session()->forget(['identity_review_user','identity_review_until']);
        $request->session()->regenerate(true);
        \App\Services\SecuritySession::bind($request,$updated);
        $request->session()->put('password_hash_web',$updated->getAuthPassword());
        return response()->json(['message'=>'Password updated. Other stored database sessions have been revoked.']);
    }
}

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
    private function revoke(User $user, ?string $except=null): void {
        $user->tokens()->delete();
        if(config('session.driver')==='database') {
            $query=DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id',$user->id);
            if($except) $query->where('id','!=',$except);
            $query->delete();
        }
    }
    public function forgot(Request $request) {
        $this->guest($request);
        $data=$request->validate(['email'=>'required|email|max:254']);
        Broker::sendResetLink($data+['account_status'=>'active']);
        return response()->json(['message'=>'If the account is eligible, a reset link will be sent.']);
    }
    public function reset(Request $request) {
        $this->guest($request);
        $data=$request->validate(['email'=>'required|email|max:254','token'=>'required|string|max:255','password'=>['required','confirmed','max:255',Password::min(12)]]);
        $status=Broker::reset($data+['account_status'=>'active'],function(User $user,string $password){
            DB::transaction(function() use($user,$password){
                $user->forceFill(['password'=>$password,'remember_token'=>Str::random(60)])->save();
                $this->revoke($user);
            });
            event(new PasswordReset($user));
        });
        if($status!==Broker::PASSWORD_RESET) throw ValidationException::withMessages(['token'=>['Invalid or expired reset link.']]);
        return response()->json(['message'=>'Password updated. Sign in with your new password.']);
    }
    public function change(Request $request) {
        abort_unless($request->hasSession(),419,'Browser session required.');
        $data=$request->validate(['current_password'=>'required|string|current_password:web','password'=>['required','confirmed','different:current_password','max:255',Password::min(12)]]);
        $user=$request->user();
        DB::transaction(function() use($user,$data,$request){
            $user->forceFill(['password'=>$data['password'],'remember_token'=>Str::random(60)])->save();
            $this->revoke($user,$request->session()->getId());
            Broker::deleteToken($user);
        });
        $request->session()->forget(['identity_review_user','identity_review_until']);
        $request->session()->regenerate();
        $request->session()->put('password_hash_web',$user->getAuthPassword());
        return response()->json(['message'=>'Password updated. Other stored database sessions have been revoked.']);
    }
}

<?php
namespace App\Http\Controllers\Auth;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller {
    private function requireGuest(Request $request): void {
        abort_unless($request->hasSession(),419,'Browser session required.');
        abort_if(Auth::guard('web')->check(),409,'Sign out before using another account.');
    }
    private function normalizeEmail(Request $request): void {
        if (is_string($request->input('email'))) $request->merge(['email'=>strtolower(trim($request->input('email')))]);
    }
    private function signedIn(Request $request,User $user,int $status=200) {
        Auth::guard('web')->login($user);
        $request->session()->regenerate(true);
        $request->session()->forget(['mfa_user','mfa_pending_secret','mfa_pending_until','mfa_pending_user']);
        \App\Services\SecuritySession::bind($request,$user);
        \App\Services\SecuritySession::record($user->id,'sign_in');
        return response()->json(['user'=>$user->fresh()->accountSummary()],$status);
    }
    public function register(Request $request) {
        $this->requireGuest($request);
        $this->normalizeEmail($request);
        $data=$request->validate(['name'=>'required|string|max:150','email'=>'required|email|max:254|unique:users,email','password'=>['required','confirmed','max:255',Password::min(12),new \App\Rules\PasswordByteLimit]]);
        $user=new User(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password']]);
        $user->role='patient';
        $user->account_status='active';
        $user->save();
        return $this->signedIn($request,$user->fresh(),201);
    }
    public function login(Request $request) {
        $this->requireGuest($request);
        $this->normalizeEmail($request);
        $data=$request->validate(['email'=>'required|email|max:254','password'=>['required','string','max:255',new \App\Rules\PasswordByteLimit]]);
        if (!Auth::guard('web')->attempt($data+['account_status'=>'active'])) throw ValidationException::withMessages(['email'=>['Invalid credentials or account unavailable.']]);
        $request->session()->regenerate(true);
        $request->session()->forget(['mfa_user','mfa_pending_secret','mfa_pending_until','mfa_pending_user']);
        \App\Services\SecuritySession::bind($request,$request->user());
        \App\Services\SecuritySession::record($request->user()->id,'sign_in');
        return response()->json(['user'=>$request->user()->accountSummary()]);
    }
    public function activate(Request $request) {
        $this->requireGuest($request);
        $this->normalizeEmail($request);
        $data=$request->validate(['email'=>'required|email|max:254','code'=>'required|string|size:64','password'=>['required','confirmed','max:255',Password::min(12),new \App\Rules\PasswordByteLimit]]);
        $user=DB::transaction(function () use ($data) {
            $user=User::where('email',$data['email'])->where('account_status','invited')->lockForUpdate()->first();
            $invitation=$user?->staffInvitation()->lockForUpdate()->first();
            if (!$user || !$invitation || $invitation->accepted_at || $invitation->expires_at->isPast() || !hash_equals($invitation->token_hash,hash('sha256',$data['code']))) {
                throw ValidationException::withMessages(['code'=>['Invalid or expired invitation.']]);
            }
            abort_unless(in_array($user->role,['csr','doctor'],true),403);
            $user->password=$data['password'];
            $user->account_status='active';
            $user->save();
            $invitation->update(['accepted_at'=>now()]);
            return $user;
        });
        return $this->signedIn($request,$user);
    }
    public function me(Request $request) { return response()->json(['user'=>$request->user()->accountSummary()]); }
    public function logout(Request $request) {
        abort_unless($request->hasSession(),419,'Browser session required.');
        \App\Services\SecuritySession::record($request->user()->id,'sign_out');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return response()->noContent();
    }
}

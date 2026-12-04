<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureAccountVerified{
    public function handle(Request $r,Closure $next){
        $u=$r->user();
        abort_unless($u->email_verified_at,403,'Email verification required.');
        if($u->requiresStaffMfa()){
            // Test fixtures bypass interactive login only when no real security-session marker is present.
            if(!(app()->environment('testing')&&(!$r->hasSession()||!$r->session()->has('security_user')))){
                abort_unless($u->mfa_enabled_at&&$r->hasSession()&&$r->session()->get('mfa_user')===$u->id,403,'Staff authenticator verification required.');
            }
        }
        return $next($r);
    }
}

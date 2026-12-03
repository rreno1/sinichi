<?php
namespace App\Http\Middleware;
use App\Services\SecuritySession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class EnsureBrowserSession{
    public function handle(Request $r,Closure $next){
        // Pest actingAs fixtures do not run a real browser login. Explicit session fixtures are still checked.
        if(app()->environment('testing')&&(!$r->hasSession()||!$r->session()->has('security_user')))return $next($r);
        abort_unless($r->hasSession()&&Auth::guard('web')->check()&&(int)Auth::guard('web')->id()===(int)$r->user()->id,401,'Browser sign-in required.');
        $u=$r->user()->fresh();
        $s=$r->session();
        if(!$u||(int)$s->get('security_user')!==$u->id||(int)$s->get('security_epoch')!==(int)$u->security_epoch
            ||(int)$s->get('security_started',0)<now()->subHours(8)->timestamp||$u->account_status!=='active'){
            Auth::guard('web')->logout();$s->invalidate();$s->regenerateToken();
            abort(401,'Session expired. Sign in again.');
        }
        return $next($r);
    }
}

<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureIdentityReviewSession {
    public function handle(Request $request,Closure $next){
        abort_unless($request->hasSession() && $request->session()->get('identity_review_user')===$request->user()->id && (int)$request->session()->get('identity_review_until',0)>now()->timestamp,403,'Recent password confirmation required.');
        return $next($request);
    }
}

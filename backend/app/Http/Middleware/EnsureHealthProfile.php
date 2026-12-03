<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureHealthProfile{
    public function handle(Request $request,Closure $next){
        abort_unless($request->user()->healthProfile()->exists(),422,'Complete your health profile first.');
        return $next($request);
    }
}

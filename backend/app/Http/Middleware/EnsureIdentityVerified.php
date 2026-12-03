<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureIdentityVerified {
    public function handle(Request $request,Closure $next){
        abort_unless($request->user()->identityApproved(),403,'Complete identity verification first.');
        return $next($request);
    }
}

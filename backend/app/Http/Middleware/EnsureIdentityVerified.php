<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureIdentityVerified {
    public function handle(Request $request,Closure $next){
        abort_unless($request->user()->verifiedPhilHealth(),403,'Complete identity and PhilHealth verification first.');
        return $next($request);
    }
}

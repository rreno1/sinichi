<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class IdentityPrototypeOnly {
    public function handle(Request $request,Closure $next){
        // Fail closed outside synthetic-data development until privacy/security launch review.
        abort_unless(app()->environment(['local','testing']),503,'Identity verification is not enabled for production.');
        return $next($request);
    }
}

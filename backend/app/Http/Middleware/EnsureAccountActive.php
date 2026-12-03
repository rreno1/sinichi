<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class EnsureAccountActive {
    public function handle(Request $request,Closure $next): Response {
        abort_unless($request->user()?->account_status==='active' && in_array($request->user()->role,['patient','csr','doctor','admin'],true),403,'Account unavailable.');
        return $next($request);
    }
}

<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class PrototypeBoundary{
    public function handle(Request $r,Closure $next){
        // Do not allow partial prototype functionality to accept real patient records.
        abort_unless(app()->environment(['local','testing']),503,'Sinichi is not enabled for live use.');
        return $next($r);
    }
}

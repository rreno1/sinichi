<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class RequestSize{
    public function handle(Request $r,Closure $next){
        $limit=$r->is('api/identity')&&$r->isMethod('POST')?5*1024*1024:256*1024;
        abort_if((int)$r->header('Content-Length',0)>$limit,413,'Request too large.');
        if(!$r->files->count())abort_if(strlen($r->getContent())>$limit,413,'Request too large.');
        return $next($r);
    }
}

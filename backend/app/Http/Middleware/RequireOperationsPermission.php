<?php

namespace App\Http\Middleware;

use App\Services\OperationsAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOperationsPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(app(OperationsAccess::class)->allows($request->user(), $permission), 403);

        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\StaffAccount;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireOperationsPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(StaffAccount::allows($request->user(), $permission), 403);

        return $next($request);
    }
}

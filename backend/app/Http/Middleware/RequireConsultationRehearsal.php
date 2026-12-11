<?php

namespace App\Http\Middleware;

use App\Models\Consultation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireConsultationRehearsal
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Consultation::enabled(), 404);

        return $next($request);
    }
}

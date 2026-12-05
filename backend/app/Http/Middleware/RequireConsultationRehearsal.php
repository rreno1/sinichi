<?php

namespace App\Http\Middleware;

use App\Services\RehearsalEnvironment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireConsultationRehearsal
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('pilot.consultation_rehearsal') && config('pilot.doctor_review')
            && RehearsalEnvironment::allows() && ! config('pilot.synthetic_only'), 404);

        return $next($request);
    }
}

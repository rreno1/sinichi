<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireDoctorReviewEnvironment
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::enabled(), 404);

        return $next($request);
    }

    public static function enabled(): bool
    {
        return config('pilot.doctor_review') && ! config('pilot.synthetic_only')
            && (app()->environment('local', 'testing') || RestrictVideoSandbox::videoStagingReady() || RestrictOwnerAcceptance::ready());
    }
}

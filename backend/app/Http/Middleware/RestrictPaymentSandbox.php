<?php

namespace App\Http\Middleware;

use App\Services\RehearsalEnvironment;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictPaymentSandbox
{
    public function handle(Request $request, Closure $next): Response
    {
        $video = RehearsalEnvironment::videoStagingRequested();
        if (! $video && ! RehearsalEnvironment::stagingRequested()) {
            return $next($request);
        }

        abort_unless(($video ? RehearsalEnvironment::videoStagingReady() : RehearsalEnvironment::stagingReady())
            && $request->getSchemeAndHttpHost() === config('app.url'), 404);

        if ($video) {
            abort_unless(
                ($request->isMethod('GET') && $request->path() === '/')
                || (in_array($request->method(), ['GET', 'HEAD', 'POST'], true)
                    && in_array($request->path(), ['login', 'doctor/login'], true))
                || $request->routeIs('logout', 'dashboard', 'doctor.dashboard')
                || ($request->routeIs('consultations.*') && ! $request->routeIs('consultations.payment.*')),
                404
            );
        }

        // Only the Xendit callback bypasses tester access. Its handler checks x-callback-token.
        if (! $video && $request->isMethod('POST') && $request->path() === 'webhooks/xendit') {
            return $next($request);
        }

        $validPassword = hash_equals((string) config($video ? 'pilot.video_sandbox_password_hash' : 'pilot.payment_sandbox_password_hash'),
            hash('sha256', (string) $request->getPassword()));

        if ($request->getUser() !== ($video ? 'agac-video' : 'agac-uat') || ! $validPassword) {
            return response('Authentication required.', 401, [
                'WWW-Authenticate' => $video ? 'Basic realm="Agac video rehearsal"' : 'Basic realm="Agac payment sandbox"',
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        return $next($request);
    }
}

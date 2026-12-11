<?php

namespace App\Http\Middleware;

use App\Models\ConsultationVideoRoom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictVideoSandbox
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::videoStagingRequested()) {
            return $next($request);
        }

        abort_unless(self::videoStagingReady()
            && $request->getSchemeAndHttpHost() === config('app.url'), 404);

        // This middleware runs before the router, so named routes are not available here.
        $path = $request->path();
        $read = in_array($request->method(), ['GET', 'HEAD'], true);
        $post = $request->isMethod('POST');
        abort_unless(
            ($read && in_array($path, ['/', 'login', 'doctor/login', 'dashboard', 'doctor/dashboard', 'consultations'], true))
            || ($read && preg_match('~\Aconsultations/[0-9]+(?:/status)?\z~', $path) === 1)
            || ($read && preg_match('~\Aapi/v1/consultations/[0-9]+/status\z~', $path) === 1)
            || ($post && in_array($path, ['login', 'doctor/login', 'logout', 'consultations', 'consultations/availability', 'consultations/heartbeat'], true))
            || ($post && preg_match('~\Aconsultations/[0-9]+/(?:join|leave|respond|video/(?:connect|poll|signal|disconnect))\z~', $path) === 1),
            404
        );

        $validPassword = hash_equals((string) config('pilot.video_sandbox_password_hash'),
            hash('sha256', (string) $request->getPassword()));

        if ($request->getUser() !== 'agac-video' || ! $validPassword) {
            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="Agac video rehearsal"',
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        return $next($request);
    }

    public static function videoStagingRequested(): bool
    {
        return app()->environment('staging') && config('pilot.video_sandbox');
    }

    public static function videoStagingReady(): bool
    {
        return self::videoStagingRequested()
            && ! config('app.debug') && ! config('pilot.synthetic_only')
            && config('pilot.consultation_rehearsal') && config('pilot.doctor_review')
            && config('video.enabled') && ConsultationVideoRoom::relayConfigured()
            && ! config('premium.rehearsal')
            && config('session.secure') && config('session.encrypt')
            && config('mail.default') === 'array'
            && preg_match('/\Ahttps:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', (string) config('app.url')) === 1
            && preg_match('/\A[0-9a-f]{64}\z/', (string) config('pilot.video_sandbox_password_hash')) === 1;
    }
}

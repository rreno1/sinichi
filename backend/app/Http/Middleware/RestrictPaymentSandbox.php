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
        if (! RehearsalEnvironment::stagingRequested()) {
            return $next($request);
        }

        abort_unless(RehearsalEnvironment::stagingReady()
            && $request->getSchemeAndHttpHost() === config('app.url'), 404);

        // Only the Xendit callback bypasses tester access. Its handler checks x-callback-token.
        if ($request->isMethod('POST') && $request->path() === 'webhooks/xendit') {
            return $next($request);
        }

        $validPassword = hash_equals((string) config('pilot.payment_sandbox_password_hash'),
            hash('sha256', (string) $request->getPassword()));

        if ($request->getUser() !== 'agac-uat' || ! $validPassword) {
            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="Agac payment sandbox"',
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        return $next($request);
    }
}

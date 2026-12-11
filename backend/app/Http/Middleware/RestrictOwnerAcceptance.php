<?php

namespace App\Http\Middleware;

use App\Services\OwnerAcceptance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictOwnerAcceptance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! OwnerAcceptance::requested()) {
            return $next($request);
        }

        abort_unless(OwnerAcceptance::ready() && $request->getSchemeAndHttpHost() === config('app.url'), 404);

        if (OwnerAcceptance::free()) {
            abort_if(preg_match(
                '~\A(?:payment-methods(?:/.*)?|consultations/[0-9]+/payment(?:/.*)?|webhooks/xendit)/?\z~',
                $request->decodedPath()
            ) === 1, 404);
        }

        if (OwnerAcceptance::usesAppSignIn()) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
        }

        // Sandbox callbacks authenticate in their controller before processing any event.
        if ($request->isMethod('POST') && $request->getPathInfo() === '/webhooks/xendit') {
            return $next($request);
        }

        if ($request->getUser() !== 'agac-owner' || ! hash_equals(
            (string) config('pilot.owner_password_hash'),
            hash('sha256', (string) $request->getPassword())
        )) {
            return response('Authentication required.', 401, [
                'WWW-Authenticate' => 'Basic realm="Agac private launch testing"',
                'Cache-Control' => 'no-store, private',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]);
        }

        // Block an unapproved address before it can enter signup, recovery or invite records.
        if ($request->isMethod('POST') && $request->has('email')) {
            $email = $request->input('email');
            abort_unless(is_string($email) && in_array(strtolower(trim($email)), OwnerAcceptance::recipients(), true), 403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}

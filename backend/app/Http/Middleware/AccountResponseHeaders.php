<?php

namespace App\Http\Middleware;

use App\Models\ConsultationVideoRoom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AccountResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = base64_encode(random_bytes(24));
        $request->attributes->set('scriptNonce', $nonce);
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $deviceCheck = $request->routeIs('doctor.orientation')
            || ($request->routeIs('consultations.show') && ConsultationVideoRoom::enabled());
        $response->headers->set('Permissions-Policy', $deviceCheck ? 'camera=(self), microphone=(self), geolocation=()' : 'camera=(), microphone=(), geolocation=()');
        $media = $deviceCheck ? "; media-src 'self' blob:" : '';
        $response->headers->set('Content-Security-Policy', "default-src 'none'; script-src 'self' 'nonce-{$nonce}'; connect-src 'self'; style-src 'self'; font-src 'self'; img-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'".$media);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}

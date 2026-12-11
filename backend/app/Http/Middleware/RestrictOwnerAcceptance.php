<?php

namespace App\Http\Middleware;

use App\Models\ConsultationVideoRoom;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictOwnerAcceptance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! self::requested()) {
            return $next($request);
        }

        abort_unless(self::ready() && $request->getSchemeAndHttpHost() === config('app.url'), 404);

        if (self::usesAppSignIn()) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

            return $response;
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
            abort_unless(is_string($email) && in_array(strtolower(trim($email)), self::recipients(), true), 403);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public static function requested(): bool
    {
        return (bool) config('pilot.owner_acceptance');
    }

    public static function free(): bool
    {
        return self::requested() && (bool) config('pilot.owner_free');
    }

    public static function usesAppSignIn(): bool
    {
        return self::free() && (bool) config('pilot.owner_app_sign_in');
    }

    public static function ready(): bool
    {
        $origin = (string) config('app.url');
        $database = (string) config('pilot.owner_database');

        return self::requested() && app()->environment('production')
            && ! config('app.debug') && filled(config('app.key'))
            && preg_match('/\Ahttps:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', $origin) === 1
            && ! config('pilot.synthetic_only') && ! config('pilot.video_sandbox')
            && config('pilot.doctor_review') && config('pilot.consultation_rehearsal')
            && config('video.enabled') && ConsultationVideoRoom::relayConfigured()
            && self::free()
            && ! config('premium.rehearsal')
            && config('session.secure') && config('session.encrypt') && config('session.http_only')
            && config('database.default') === 'mysql' && $database !== ''
            && config('database.connections.mysql.database') === $database
            && blank(config('database.connections.mysql.url'))
            && config('queue.default') === 'sync' && config('mail.default') === 'smtp'
            && config('mail.mailers.smtp.scheme') === 'smtps'
            && filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.username'))
            && filled(config('mail.mailers.smtp.password'))
            && blank(config('mail.mailers.smtp.url'))
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false
            && self::recipients() !== []
            && (self::usesAppSignIn()
                || preg_match('/\A[0-9a-f]{64}\z/', (string) config('pilot.owner_password_hash')) === 1);
    }

    public static function recipients(): array
    {
        $recipients = array_values(array_unique(array_filter(array_map(
            static fn (string $address): string => strtolower(trim($address)),
            explode(',', (string) config('pilot.owner_email_recipients'))
        ))));

        return count($recipients) <= 12
            && collect($recipients)->every(fn (string $address) => filter_var($address, FILTER_VALIDATE_EMAIL) !== false)
                ? $recipients : [];
    }
}

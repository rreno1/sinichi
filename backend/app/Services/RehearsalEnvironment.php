<?php

namespace App\Services;

final class RehearsalEnvironment
{
    public static function allows(): bool
    {
        return app()->environment('local', 'testing') || self::stagingReady();
    }

    public static function stagingRequested(): bool
    {
        return app()->environment('staging') && config('pilot.payment_sandbox');
    }

    public static function stagingReady(): bool
    {
        $origin = (string) config('app.url');

        return self::stagingRequested()
            && ! config('app.debug')
            && ! config('pilot.synthetic_only')
            && ! config('video.enabled')
            && ! config('premium.rehearsal')
            && config('session.secure') && config('session.encrypt')
            && config('mail.default') === 'array'
            && preg_match('/\Ahttps:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', $origin) === 1
            && rtrim((string) config('xendit.return_origin'), '/') === $origin
            && preg_match('/\A[0-9a-f]{64}\z/', (string) config('pilot.payment_sandbox_password_hash')) === 1;
    }
}

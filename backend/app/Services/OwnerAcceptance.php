<?php

namespace App\Services;

use App\Models\ConsultationVideoRoom;

final class OwnerAcceptance
{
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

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
        $fee = (int) config('xendit.consultation_fee_minor');
        $share = (int) config('xendit.doctor_fee_minor');

        return self::requested() && app()->environment('production')
            && ! config('app.debug') && filled(config('app.key'))
            && preg_match('/\Ahttps:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', $origin) === 1
            && ! config('pilot.synthetic_only') && ! config('pilot.video_sandbox')
            && config('pilot.doctor_review') && config('pilot.consultation_rehearsal')
            && config('video.enabled') && ConsultationVideoRoom::relayConfigured()
            && self::paymentConfigurationAllows($origin, $fee, $share)
            && ! config('xendit.saved_card_rehearsal') && ! config('premium.rehearsal')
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

    private static function paymentConfigurationAllows(string $origin, int $fee, int $share): bool
    {
        if (self::free()) {
            return ! config('xendit.enabled') && ! config('xendit.paid_rehearsal')
                && blank(config('xendit.secret_key')) && blank(config('xendit.webhook_token'))
                && blank(config('xendit.business_id')) && blank(config('xendit.return_origin'))
                && $fee === 0 && $share === 0;
        }

        return config('xendit.enabled') && config('xendit.paid_rehearsal')
            && config('xendit.return_origin') === $origin
            && str_starts_with((string) config('xendit.secret_key'), 'xnd_development_')
            && filled(config('xendit.business_id')) && filled(config('xendit.webhook_token'))
            && $fee > 0 && $fee <= 10000000 && $share > 0 && $share <= $fee;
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

<?php

namespace App\Services;

use App\Models\ConsultationVideoRoom;

final class RehearsalEnvironment
{
    public static function allows(): bool
    {
        return app()->environment('local', 'testing') || self::videoStagingReady() || OwnerAcceptance::ready();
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
            && ! config('xendit.enabled') && ! config('xendit.paid_rehearsal') && ! config('xendit.saved_card_rehearsal')
            && ! config('premium.rehearsal')
            && config('session.secure') && config('session.encrypt')
            && config('mail.default') === 'array'
            && preg_match('/\Ahttps:\/\/[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', (string) config('app.url')) === 1
            && preg_match('/\A[0-9a-f]{64}\z/', (string) config('pilot.video_sandbox_password_hash')) === 1;
    }
}

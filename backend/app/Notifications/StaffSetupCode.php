<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffSetupCode extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 15;

    public function __construct(#[\SensitiveParameter] public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('agac telecare Operations account setup')
            ->line('An administrator invited you to set up your individual staff account.')
            ->line('Your single-use setup code is: '.$this->code)
            ->action('Set up staff account', rtrim(config('app.url'), '/').route('staff.setup', absolute: false))
            ->line('The code expires after 24 hours. Do not share it. If unexpected, contact your administrator.');
    }
}

<?php
namespace App\Notifications;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
class VerifyAccountEmail extends Notification{
    public function __construct(private string $token){}
    public function via(object $notifiable):array{return ['mail'];}
    public function toMail(object $notifiable):MailMessage{
        return (new MailMessage)->subject('Sinichi email verification')->line('Copy the verification code into your signed-in Sinichi account.')->line($this->token)->line('The code expires in 15 minutes. Never share it with anyone. If you did not request it, ignore this message.');
    }
}

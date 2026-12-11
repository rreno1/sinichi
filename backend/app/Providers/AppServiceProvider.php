<?php

namespace App\Providers;

use App\Http\Middleware\RestrictOwnerAcceptance;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadViewsFrom(base_path('../frontend'), 'sinichi');

        Event::listen(MessageSending::class, static function (MessageSending $event): ?bool {
            if (! RestrictOwnerAcceptance::requested()) {
                return null;
            }

            $message = $event->message;
            $targets = [...$message->getTo(), ...$message->getCc(), ...$message->getBcc()];
            if (! RestrictOwnerAcceptance::ready() || $targets === []) {
                return false;
            }

            foreach ($targets as $target) {
                if (! in_array(strtolower($target->getAddress()), RestrictOwnerAcceptance::recipients(), true)) {
                    return false;
                }
            }

            return null;
        });

        RateLimiter::for('account-login', fn (Request $request) => [
            Limit::perMinute(30)->by('ip:'.$request->ip()),
            Limit::perMinute(8)->by($this->emailKey($request).':'.$request->ip()),
        ]);
        RateLimiter::for('account-recovery', fn (Request $request) => [
            Limit::perMinutes(10, 12)->by('ip:'.$request->ip()),
            Limit::perMinutes(10, 3)->by($this->emailKey($request).':'.$request->ip()),
        ]);

        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/')
            .route(in_array($user->role, ['doctor', 'staff'], true) ? $user->role.'.password.reset' : 'password.reset', ['token' => $token, 'email' => $user->email], absolute: false));
    }

    private function emailKey(Request $request): string
    {
        $email = $request->input('email');

        return hash('sha256', is_string($email) ? Str::lower(trim($email)) : '');
    }
}

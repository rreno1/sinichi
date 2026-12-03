<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn ($user,$token) => rtrim(config('auth.frontend_url'),'/').'/#reset?'.http_build_query(['email'=>$user->email,'token'=>$token], '', '&', PHP_QUERY_RFC3986));
    }
}

<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias([
            'role'=>\App\Http\Middleware\EnsureRole::class,
            'active'=>\App\Http\Middleware\EnsureAccountActive::class,
            'onboarded'=>\App\Http\Middleware\EnsureOnboarded::class,
            'identity.prototype'=>\App\Http\Middleware\IdentityPrototypeOnly::class,
            'identity.review'=>\App\Http\Middleware\EnsureIdentityReviewSession::class,
            'identity.verified'=>\App\Http\Middleware\EnsureIdentityVerified::class,
        ]);
        $middleware->api(prepend:[\App\Http\Middleware\PrototypeBoundary::class],append:[\App\Http\Middleware\NoStore::class]);
        $middleware->alias(['browser.session'=>\App\Http\Middleware\EnsureBrowserSession::class]);
        $middleware->trimStrings(except:['password','password_confirmation','current_password','token','code']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password','password_confirmation','current_password','token','code','card','selfie','member_number','sdp','subjective','objective','assessment','plan','patient_summary','correction','eligibility_reference','partner_reference']);
        $exceptions->respond(function(\Symfony\Component\HttpFoundation\Response $response){
            return request()->is('api/*','sanctum/*')?\App\Http\Middleware\NoStore::secure($response):$response;
        });
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
    })->create();

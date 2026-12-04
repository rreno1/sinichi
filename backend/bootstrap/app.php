<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(static fn (\Illuminate\Http\Request $request) => $request->is('api/encounters/*/documents/*/pdf') ? null : route('login'));
        $middleware->alias([
            'browser.session'=>\App\Http\Middleware\EnsureBrowserSession::class,
            'role'=>\App\Http\Middleware\EnsureRole::class,
            'active'=>\App\Http\Middleware\EnsureAccountActive::class,
            'onboarded'=>\App\Http\Middleware\EnsureOnboarded::class,
            'identity.prototype'=>\App\Http\Middleware\IdentityPrototypeOnly::class,
            'identity.review'=>\App\Http\Middleware\EnsureIdentityReviewSession::class,
            'identity.verified'=>\App\Http\Middleware\EnsureIdentityVerified::class,
        ]);
        $middleware->api(prepend:[\App\Http\Middleware\PrototypeBoundary::class,\App\Http\Middleware\RequestSize::class],append:[\App\Http\Middleware\NoStore::class]);
        // Preserve WebRTC SDP line delimiters exactly as received.
        $middleware->trimStrings(except:['password','password_confirmation','current_password','token','code','sdp']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password','password_confirmation','current_password','token','code','card','selfie','member_number','sdp','subjective','objective','assessment','plan','patient_summary','correction','eligibility_reference','partner_reference']);
        // Do not include raw database bindings, request bodies, patient content or tokens in API error logs.
        $exceptions->report(function(\Throwable $e){
            if(app()->bound('request')&&request()->is('api/*')){
                \Illuminate\Support\Facades\Log::error('API operation failed.',['exception_class'=>get_class($e),'route'=>request()->route()?->uri()]);
                return false;
            }
        });
        $exceptions->respond(function(\Symfony\Component\HttpFoundation\Response $response){
            if(request()->is('api/*')&&$response->getStatusCode()>=500)$response=response()->json(['message'=>$response->getStatusCode()===503?'Service unavailable.':'Unable to complete request.'],$response->getStatusCode());
            return request()->is('api/*','sanctum/*')?\App\Http\Middleware\NoStore::secure($response):$response;
        });
        $exceptions->shouldRenderJsonWhen(fn ($request, $e) => $request->is('api/*') || $request->expectsJson());
    })->create();

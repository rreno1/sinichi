<?php

use App\Http\ActionError;
use App\Http\Middleware\AccountResponseHeaders;
use App\Http\Middleware\RequireApprovedPilotAccount;
use App\Http\Middleware\RestrictOwnerAcceptance;
use App\Http\Middleware\RestrictVideoSandbox;
use App\Services\RehearsalEnvironment;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RestrictVideoSandbox::class);
        $middleware->prepend(RestrictOwnerAcceptance::class);
        $middleware->trimStrings(except: ['sdp']);
        $middleware->validateCsrfTokens(except: ['webhooks/xendit']);
        $middleware->web(append: [RequireApprovedPilotAccount::class], prepend: [AccountResponseHeaders::class]);
        $middleware->appendToPriorityList(StartSession::class, RequireApprovedPilotAccount::class);
        $middleware->redirectUsersTo(fn (Request $request) => match ($request->user()?->role) {
            'doctor' => '/doctor/dashboard',
            'admin' => '/admin/doctors',
            'staff' => '/staff/dashboard',
            default => RehearsalEnvironment::videoStagingRequested() ? '/dashboard' : '/onboarding',
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request, \Throwable $exception) => $request->is('api/v1/*') || $request->expectsJson());
        $exceptions->render(fn (HttpExceptionInterface $error, Request $request) => ActionError::render($error, $request));
        $exceptions->dontFlash(['code', 'token', 'invitation_token', 'client', 'sdp', 'fields', 'reason', 'setup_code']);
    })
    ->create();

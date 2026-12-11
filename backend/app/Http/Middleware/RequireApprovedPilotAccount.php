<?php

namespace App\Http\Middleware;

use App\Services\OwnerAcceptance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireApprovedPilotAccount
{
    private const GET_PATHS = [
        '/', 'login', 'doctor/login', 'admin/login', 'staff/login',
        'register', 'doctor/register', 'verify-email', 'doctor/verify-email',
        'forgot-password', 'doctor/forgot-password', 'staff/forgot-password', 'staff/setup',
    ];

    private const POST_PATHS = [
        'login', 'doctor/login', 'admin/login', 'staff/login',
        'register', 'doctor/register', 'verify-email', 'doctor/verify-email',
        'verify-email/resend', 'doctor/verify-email/resend', 'forgot-password',
        'doctor/forgot-password', 'staff/forgot-password', 'reset-password',
        'doctor/reset-password', 'staff/reset-password', 'staff/setup',
    ];

    private const ACCOUNT_FORM_ROUTES = [
        'login' => 'login',
        'doctor/login' => 'doctor.login',
        'admin/login' => 'admin.login',
        'staff/login' => 'staff.login',
        'register' => 'register',
        'doctor/register' => 'doctor.register',
        'forgot-password' => 'password.request',
        'doctor/forgot-password' => 'doctor.password.request',
        'staff/forgot-password' => 'staff.password.request',
        'staff/setup' => 'staff.setup',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! OwnerAcceptance::usesAppSignIn()) {
            return $next($request);
        }

        $approved = OwnerAcceptance::recipients();
        $user = $request->user();
        $path = $request->path();
        if ($request->isMethod('POST') && $request->has('email')) {
            $email = $request->input('email');
            if (! is_string($email) || ! in_array(strtolower(trim($email)), $approved, true)) {
                $form = self::ACCOUNT_FORM_ROUTES[$path] ?? null;
                abort_if($user || $request->expectsJson() || $form === null, 403);

                return redirect()->route($form)
                    ->withErrors(['email' => 'Use an approved test email to continue with this private preview.'])
                    ->withInput(['email' => is_string($email) && strlen($email) <= 254 ? $email : '']);
            }
        }

        if ($user) {
            abort_unless(in_array(strtolower(trim((string) $user->email)), $approved, true)
                || ($request->isMethod('POST') && $request->routeIs('logout')), 403);

            return $next($request);
        }

        $read = $request->isMethod('GET') || $request->isMethod('HEAD');
        if (($read && (in_array($path, self::GET_PATHS, true)
                || $request->routeIs('password.reset', 'doctor.password.reset', 'staff.password.reset')))
            || ($request->isMethod('POST') && in_array($path, self::POST_PATHS, true))) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 401);

        return redirect()->route(match (true) {
            $request->routeIs('doctor.*') => 'doctor.login',
            $request->routeIs('staff.*') => 'staff.login',
            $request->routeIs('admin.*') => 'admin.login',
            default => 'login',
        });
    }
}

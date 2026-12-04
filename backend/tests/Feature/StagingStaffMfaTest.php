<?php

use App\Http\Middleware\EnsureAccountVerified;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('omits MFA only for synthetic staff in the exact team staging environment', function () {
    $staff = new User(['email' => 'csr@sinichi.test']);
    $staff->forceFill(['role' => 'csr', 'email_verified_at' => now()]);
    $other = new User(['email' => 'staff@example.com']);
    $other->forceFill(['role' => 'csr']);
    $request = Request::create('/api/csr/queue');
    $request->setUserResolver(fn () => $staff);
    $middleware = new EnsureAccountVerified;
    $respond = fn () => response('ok');
    $original = app()->environment();
    try {
        app()->instance('env', 'local');
        config(['app.url' => 'https://deft-gray-finch-93.hostingersite.com']);
        expect($staff->requiresStaffMfa())->toBeFalse();
        expect($other->requiresStaffMfa())->toBeTrue();
        expect($middleware->handle($request, $respond)->getStatusCode())->toBe(200);
        $staff->forceFill(['email_verified_at' => null]);
        expect(fn () => $middleware->handle($request, $respond))->toThrow(HttpException::class, 'Email verification required.');
        app()->instance('env', 'production');
        expect($staff->requiresStaffMfa())->toBeTrue();
        app()->instance('env', 'local');
        config(['app.url' => 'https://example.com']);
        expect($staff->requiresStaffMfa())->toBeTrue();
    } finally {
        app()->instance('env', $original);
    }
});

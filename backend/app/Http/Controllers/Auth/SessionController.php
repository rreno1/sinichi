<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordByteLimit;
use App\Services\OperationsAccess;
use App\Services\RehearsalEnvironment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class SessionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->signIn($request, 'patient');
    }

    public function doctor(Request $request): RedirectResponse
    {
        return $this->signIn($request, 'doctor');
    }

    public function admin(Request $request): RedirectResponse
    {
        return $this->signIn($request, 'admin');
    }

    public function staff(Request $request): RedirectResponse
    {
        return $this->signIn($request, 'staff');
    }

    private function signIn(Request $request, string $role): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['bail', 'required', 'string', new PasswordByteLimit],
        ]);
        $accepted = Auth::attemptWhen(
            ['email' => Str::lower($data['email']), 'password' => $data['password'], 'role' => $role],
            fn (User $user) => $user->email_verified_at !== null
                && ($role !== 'staff' || app(OperationsAccess::class)->allows($user, 'workspace')),
        );
        if (! $accepted) {
            return back()->withErrors(['email' => 'Sign-in failed. Check your email and password and verify your email if you just registered.'])
                ->withInput(['email' => $data['email']]);
        }
        $request->session()->forget(['patient_registration', 'doctor_registration']);
        $request->session()->regenerate(true);

        return to_route(match ($role) {
            'doctor' => 'doctor.dashboard',
            'admin' => 'admin.doctors',
            'staff' => 'staff.dashboard',
            default => RehearsalEnvironment::videoStagingRequested() ? 'dashboard' : 'onboarding',
        });
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}

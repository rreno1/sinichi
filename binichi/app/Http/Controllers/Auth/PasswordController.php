<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordByteLimit;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:254']]);
        Password::sendResetLink(['email' => Str::lower($data['email']), 'role' => 'patient']);

        return back()->with('status', 'If an account can be recovered, a reset link will arrive by email.');
    }

    public function edit(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('sinichi::auth.reset', ['token' => $token, 'email' => is_string($email) ? $email : '']);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => PasswordByteLimit::rules(),
        ]);
        $data['email'] = Str::lower($data['email']);
        $status = DB::transaction(function () use ($data): string {
            // Serialize reset attempts for the same patient, including token consumption.
            User::where('email', $data['email'])->where('role', 'patient')->lockForUpdate()->first();

            return Password::reset($data + ['role' => 'patient'], function (User $user, string $password): void {
                $user->password = $password;
                $user->setRememberToken(Str::random(60));
                $user->save();

                if (config('session.driver') === 'database') {
                    DB::connection(config('session.connection'))->table(config('session.table'))
                        ->where('user_id', $user->getKey())->delete();
                }
                event(new PasswordReset($user));
            });
        }, attempts: 3);
        if ($status !== Password::PasswordReset) {
            return back()->withErrors(['email' => 'That reset link is expired or invalid. Request a new link.'])
                ->withInput(['email' => $data['email']]);
        }
        $request->session()->regenerate(true);

        return to_route('login')->with('status', 'Password updated. Sign in with your new password.');
    }
}

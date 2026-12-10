<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordByteLimit;
use App\Services\OperationsAccess;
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
        $role = $this->role($request);
        $email = Str::lower($data['email']);
        $user = User::where('email', $email)->where('role', $role)->first();
        if ($this->recoverable($user, $role)) {
            Password::sendResetLink(['email' => $email, 'role' => $role]);
        }

        return back()->with('status', 'If an account can be recovered, a reset link will arrive by email.');
    }

    public function edit(Request $request, string $token): View
    {
        $email = $request->query('email');

        return view('sinichi::auth.reset', ['token' => $token, 'email' => is_string($email) ? $email : '', 'accountRole' => $this->role($request)]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:128'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => PasswordByteLimit::rules(),
        ]);
        $data['email'] = Str::lower($data['email']);
        $role = $this->role($request);
        $status = DB::transaction(function () use ($data, $role): string {
            // Serialize reset attempts for the same account, including token consumption.
            $user = User::where('email', $data['email'])->where('role', $role)->lockForUpdate()->first();
            if (! $this->recoverable($user, $role)) {
                return Password::InvalidUser;
            }

            return Password::reset($data + ['role' => $role], function (User $user, string $password): void {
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

        return to_route($role === 'patient' ? 'login' : $role.'.login')->with('status', 'Password updated. Sign in with your new password.');
    }

    private function role(Request $request): string
    {
        $role = $request->route('accountRole') ?? 'patient';
        abort_unless(in_array($role, ['patient', 'doctor', 'staff'], true), 404);

        return $role;
    }

    private function recoverable(?User $user, string $role): bool
    {
        return $user !== null && $user->email_verified_at !== null
            && ($role !== 'staff' || app(OperationsAccess::class)->allows($user, 'workspace'));
    }
}

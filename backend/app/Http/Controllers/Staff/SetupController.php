<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SetupController extends Controller
{
    public function store(Request $request, StaffAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'setup_code' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
            'password' => PasswordByteLimit::rules(),
        ]);
        if (! $accounts->activate($data['email'], $data['setup_code'], $data['password'])) {
            return back()->withErrors(['email' => 'Setup failed. Check your email and code or contact your administrator.']);
        }
        $request->session()->regenerate(true);

        return to_route('staff.login')->with('status', 'Staff account activated. Sign in with your own password.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordByteLimit;
use App\Services\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        $accounts = DB::table('staff_accounts as s')->join('users as u', 'u.id', '=', 's.user_id')
            ->orderBy('u.name')->paginate(25, ['s.user_id', 's.state', 's.verification', 's.billing', 'u.name', 'u.email', 'u.email_verified_at']);

        return view('sinichi::admin.staff', compact('accounts'));
    }

    public function invite(Request $request, StaffAccounts $accounts): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'verification' => ['sometimes', 'accepted'],
            'billing' => ['sometimes', 'accepted'],
            'password' => ['required', 'string', new PasswordByteLimit],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Confirm your current password.']);
        }
        if (! $request->boolean('verification') && ! $request->boolean('billing')) {
            return back()->withErrors(['permissions' => 'Select at least one permission.']);
        }
        if (! $accounts->invite($request->user(), $data['name'], $data['email'], $request->boolean('verification'), $request->boolean('billing'))) {
            return back()->withErrors(['email' => 'This address already belongs to an account or cannot be invited.']);
        }

        return to_route('admin.staff')->with('status', 'Setup invitation queued for email delivery.');
    }

    public function update(Request $request, StaffAccounts $accounts, User $staff): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'verification' => ['sometimes', 'accepted'],
            'billing' => ['sometimes', 'accepted'],
            'password' => ['required', 'string', new PasswordByteLimit],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Confirm your current password.']);
        }
        $accounts->update($request->user(), $staff, (bool) $data['enabled'], $request->boolean('verification'), $request->boolean('billing'));

        return to_route('admin.staff')->with('status', 'Staff access updated.');
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\DoctorInvitations;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DoctorInvitationController extends Controller
{
    public function store(Request $request, DoctorInvitations $invitations): View|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', new PasswordByteLimit],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Confirm your current password.']);
        }

        $invitation = $invitations->issue($data['email'], $request->user());
        if (! $invitation) {
            return back()->withErrors(['email' => 'An account already exists. Contact support before inviting this address.']);
        }

        return view('sinichi::admin.invitation', ['invitation' => $invitation, 'email' => $data['email']]);
    }
}

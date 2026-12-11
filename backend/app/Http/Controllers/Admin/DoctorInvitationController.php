<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoctorInvitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class DoctorInvitationController extends Controller
{
    public function store(Request $request): View|RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'password' => ['required', 'string', self::passwordByteLimit()],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Confirm your current password.']);
        }

        $invitation = DoctorInvitation::issue($data['email'], $request->user());
        if (! $invitation) {
            return back()->withErrors(['email' => 'An account already exists. Contact support before inviting this address.']);
        }

        return view('sinichi::admin.invitation', ['invitation' => $invitation, 'email' => $data['email']]);
    }
}

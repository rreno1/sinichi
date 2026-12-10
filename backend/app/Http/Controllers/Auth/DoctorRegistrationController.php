<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\PatientRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DoctorRegistrationController extends Controller
{
    public function store(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $data = $request->validate([
            'invitation_token' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'name' => ['required', 'string', 'max:120'],
            'password' => PasswordByteLimit::rules(),
        ]);
        $email = Str::lower($data['email']);
        $digest = hash('sha256', $data['invitation_token']);
        if (! $registration->activeInvitation($digest, $email)) {
            $request->session()->forget('doctor_registration');
            return back()->withErrors(['invitation_token' => 'This invitation is invalid, expired or already used. Contact the administrator.'])
                ->withInput(['email' => $email, 'name' => $data['name']]);
        }

        $token = Str::random(64);
        if (! $registration->start($token, $email, $data['name'], $data['password'], $digest)) {
            $request->session()->forget('doctor_registration');
            return back()->withErrors(['email' => 'Registration could not be started. If you already have an account, sign in. Otherwise, try again later or contact the administrator.'])
                ->withInput(['email' => $email, 'name' => $data['name']]);
        }
        $request->session()->put('doctor_registration', $token);

        return to_route('doctor.verify.show');
    }

    public function show(Request $request, PatientRegistration $registration): View|RedirectResponse
    {
        $token = $request->session()->get('doctor_registration');
        if (! is_string($token) || ! $registration->pending($token, doctor: true)) {
            $request->session()->forget('doctor_registration');

            return to_route('doctor.register')->withErrors(['email' => 'Registration is no longer active. Please start again or contact the administrator.']);
        }

        return view('sinichi::auth.verify', ['doctor' => true]);
    }

    public function confirm(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('doctor_registration');
        if (! is_string($token) || ! $registration->pending($token, doctor: true)) {
            $request->session()->forget('doctor_registration');

            return to_route('doctor.register')->withErrors(['email' => 'Registration is no longer active. Please start again or contact the administrator.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);
        if (! $registration->verify($token, $data['code'], doctor: true)) {
            return back()->withErrors(['code' => 'This code or invitation is no longer valid. Request a new code or contact the administrator.']);
        }
        $request->session()->forget('doctor_registration');
        $request->session()->regenerate(true);

        return to_route('doctor.login')->with('status', 'Email confirmed. Sign in to view your doctor application.');
    }

    public function resend(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('doctor_registration');
        if (! is_string($token) || ! $registration->pending($token, doctor: true)) {
            $request->session()->forget('doctor_registration');

            return to_route('doctor.register')->withErrors(['email' => 'Registration is no longer active. Please start again or contact the administrator.']);
        }
        if (! $registration->resend($token, doctor: true)) {
            return to_route('doctor.verify.show')->withErrors(['code' => 'A new code could not be sent. Wait at least one minute or try again later.']);
        }

        return to_route('doctor.verify.show')->with('status', 'A new code was queued for email delivery.');
    }
}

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
            return back()->withErrors(['invitation_token' => 'This invitation is invalid, expired or already used. Contact the administrator.'])
                ->withInput(['email' => $email, 'name' => $data['name']]);
        }

        $token = Str::random(64);
        $request->session()->put('doctor_registration', $token);
        $registration->start($token, $email, $data['name'], $data['password'], $digest);

        return to_route('doctor.verify.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        return $request->session()->has('doctor_registration')
            ? view('sinichi::auth.verify', ['doctor' => true])
            : to_route('doctor.register');
    }

    public function confirm(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('doctor_registration');
        if (! is_string($token)) {
            return to_route('doctor.register');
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
        if (! is_string($token)) {
            return to_route('doctor.register');
        }
        $registration->resend($token, doctor: true);

        return to_route('doctor.verify.show')->with('status', 'If a new code can be sent, check your inbox shortly. Wait at least one minute between requests.');
    }
}

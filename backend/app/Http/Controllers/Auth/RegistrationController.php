<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\PasswordByteLimit;
use App\Services\PatientRegistration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function store(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'name' => ['required', 'string', 'max:120'],
            'password' => PasswordByteLimit::rules(),
        ]);
        $token = Str::random(64);
        if (! $registration->start($token, Str::lower($data['email']), $data['name'], $data['password'])) {
            $request->session()->forget('patient_registration');

            return back()->withErrors(['email' => 'Registration could not be started. If you already have an account, sign in or reset your password. Otherwise, try again later.'])
                ->withInput($request->only('name', 'email'));
        }
        $request->session()->put('patient_registration', $token);

        return to_route('verify.show');
    }

    public function show(Request $request, PatientRegistration $registration): View|RedirectResponse
    {
        $token = $request->session()->get('patient_registration');
        if (! is_string($token) || ! $registration->pending($token)) {
            $request->session()->forget('patient_registration');

            return to_route('register')->withErrors(['email' => 'Registration is no longer active. Please start again.']);
        }

        return view('sinichi::auth.verify');
    }

    public function confirm(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('patient_registration');
        if (! is_string($token) || ! $registration->pending($token)) {
            $request->session()->forget('patient_registration');

            return to_route('register')->withErrors(['email' => 'Registration is no longer active. Please start again.']);
        }
        $data = $request->validate(['code' => ['required', 'string', 'regex:/\A[0-9]{6}\z/']]);
        $patient = $registration->verifyUser($token, $data['code']);
        if (! $patient) {
            return back()->withErrors(['code' => 'This code is no longer valid or does not match. Request a new code or restart registration.']);
        }
        $request->session()->forget(['patient_registration', 'doctor_registration']);
        Auth::login($patient);
        $request->session()->regenerate(true);

        return to_route('onboarding')->with('status', 'Email confirmed. Let’s set up your medical profile.');
    }

    public function resend(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('patient_registration');
        if (! is_string($token) || ! $registration->pending($token)) {
            $request->session()->forget('patient_registration');

            return to_route('register')->withErrors(['email' => 'Registration is no longer active. Please start again.']);
        }
        if (! $registration->resend($token)) {
            return to_route('verify.show')->withErrors(['code' => 'A new code could not be sent. Wait at least one minute or try again later.']);
        }

        return to_route('verify.show')->with('status', 'A new code was queued for email delivery.');
    }
}

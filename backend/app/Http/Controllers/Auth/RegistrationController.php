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
        $request->session()->put('patient_registration', $token);
        $registration->start($token, Str::lower($data['email']), $data['name'], $data['password']);

        return to_route('verify.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        return $request->session()->has('patient_registration')
            ? view('sinichi::auth.verify')
            : to_route('register');
    }

    public function confirm(Request $request, PatientRegistration $registration): RedirectResponse
    {
        $token = $request->session()->get('patient_registration');
        if (! is_string($token)) {
            return to_route('register');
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
        if (! is_string($token)) {
            return to_route('register');
        }
        $registration->resend($token);

        return to_route('verify.show')->with('status', 'If a new code can be sent, check your inbox shortly. Wait at least one minute between requests.');
    }
}

<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\PatientMedicalProfile;
use App\Services\Payments\CardNetworks;
use App\Services\Payments\PatientPaymentMethods;
use App\Services\Payments\XenditClient;
use App\Services\Payments\XenditSaveRejected;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function show(Request $request, PatientMedicalProfile $profiles, PatientPaymentMethods $methods, XenditClient $client): View|RedirectResponse
    {
        if (! $profiles->latest($request->user())) {
            return to_route('onboarding');
        }

        return view('sinichi::patients.payment-methods', [
            'preference' => $methods->preference($request->user()),
            'available' => $client->enabled(),
            'cardNetworks' => CardNetworks::labels(),
        ]);
    }

    public function start(Request $request, PatientMedicalProfile $profiles, PatientPaymentMethods $methods): RedirectResponse
    {
        abort_unless($profiles->latest($request->user()), 403);
        $validator = Validator::make($request->only('consent'), ['consent' => ['accepted']]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        try {
            return redirect()->away($methods->start($request->user()));
        } catch (XenditSaveRejected) {
            return to_route('payment-methods')->withErrors(['payment' => 'Xendit did not start card setup. You can try again or skip for now.']);
        } catch (XenditUnavailable) {
            return to_route('payment-methods')->withErrors(['payment' => 'Card setup could not be confirmed. Check the status or contact support. Do not submit card details to Sinichi.']);
        }
    }

    public function refresh(Request $request, PatientPaymentMethods $methods): RedirectResponse
    {
        $removing = $methods->preference($request->user())?->state === 'removing';
        try {
            $methods->sync($request->user());
        } catch (XenditUnavailable) {
            return to_route('payment-methods')->withErrors(['payment' => $removing
                ? 'Xendit has not confirmed card removal yet. You can check again.'
                : 'Card setup could not be verified yet. Try checking the status again.']);
        }

        return to_route('payment-methods');
    }

    public function skip(Request $request, PatientMedicalProfile $profiles, PatientPaymentMethods $methods): RedirectResponse
    {
        abort_unless($profiles->latest($request->user()), 403);
        $methods->skip($request->user());

        return to_route('dashboard');
    }

    public function remove(Request $request, PatientPaymentMethods $methods): RedirectResponse
    {
        $validator = Validator::make($request->only('confirm_remove'), ['confirm_remove' => ['accepted']]);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }
        try {
            $methods->remove($request->user());
        } catch (XenditUnavailable) {
            return to_route('payment-methods')->withErrors(['payment' => 'Card removal is pending confirmation. The card is not available for new payments. Check again.']);
        }

        return to_route('payment-methods')->with('status', 'Card removed.');
    }
}

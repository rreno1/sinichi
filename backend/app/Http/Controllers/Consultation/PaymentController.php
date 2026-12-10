<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends Controller
{
    public function start(Request $request, PaidConsultations $payments, int $consultation): RedirectResponse
    {
        $data = $request->validate(['authorize' => ['accepted'], 'method' => ['nullable', 'in:new,saved'], 'card_reference' => ['required_if:method,saved', 'nullable', 'string', 'max:100']]);
        try {
            $url = $payments->start($request->user(), $consultation, ($data['method'] ?? 'new') === 'saved', $data['card_reference'] ?? null);

            return $url ? redirect()->away($url) : to_route('consultations.show', $consultation);
        } catch (XenditUnavailable) {
            return back()->withErrors(['payment' => 'Checkout could not be confirmed. Do not start another payment. Contact support if the status remains uncertain.']);
        }
    }

    public function refresh(Request $request, ConsultationWorkflow $workflow, PaidConsultations $payments, int $consultation): RedirectResponse|JsonResponse
    {
        $workflow->participant($request->user(), $consultation);
        try {
            $payments->reconcile($consultation);
        } catch (XenditUnavailable) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Payment status could not be verified. No additional payment has been initiated.'], 503);
            }

            return back()->withErrors(['payment' => 'Payment status could not be verified. No additional payment has been initiated.']);
        }
        if ($request->expectsJson()) {
            $visit = $workflow->participant($request->user(), $consultation);
            $payment = DB::table('consultation_payments')->where('consultation_id', $consultation)->first(['state', 'encrypted_checkout']);

            return response()->json(['status' => $visit->status, 'payment_state' => $payment?->state, 'checkout_available' => (bool) $payment?->encrypted_checkout]);
        }

        return to_route('consultations.show', $consultation);
    }
}

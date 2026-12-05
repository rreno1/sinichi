<?php

namespace App\Http\Controllers\Consultation;

use App\Http\Controllers\Controller;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function start(Request $request, PaidConsultations $payments, int $consultation): RedirectResponse
    {
        $data = $request->validate(['authorize' => ['accepted'], 'method' => ['nullable', 'in:new,saved']]);
        try {
            $url = $payments->start($request->user(), $consultation, ($data['method'] ?? 'new') === 'saved');

            return $url ? redirect()->away($url) : to_route('consultations.show', $consultation);
        } catch (XenditUnavailable) {
            return back()->withErrors(['payment' => 'Checkout could not be confirmed. Do not start another payment. Contact support if the status remains uncertain.']);
        }
    }

    public function refresh(Request $request, ConsultationWorkflow $workflow, PaidConsultations $payments, int $consultation): RedirectResponse
    {
        $workflow->participant($request->user(), $consultation);
        try {
            $payments->reconcile($consultation);
        } catch (XenditUnavailable) {
            return back()->withErrors(['payment' => 'Payment status could not be verified. No additional payment has been initiated.']);
        }

        return to_route('consultations.show', $consultation);
    }
}

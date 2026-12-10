<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Payments\PaidConsultations;
use App\Services\Payments\PatientPaymentMethods;
use App\Services\Payments\XenditClient;
use App\Services\Payments\XenditUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class XenditWebhookController extends Controller
{
    public function __invoke(Request $request, XenditClient $client, PatientPaymentMethods $methods, PaidConsultations $paid): Response
    {
        abort_unless($client->enabled(), 404);
        $expected = (string) config('xendit.webhook_token');
        abort_unless($expected !== '' && hash_equals($expected, (string) $request->header('x-callback-token')), 403);
        abort_if(strlen($request->getContent()) > 65536, 413);
        if (! in_array($request->input('event'), ['payment_session.completed', 'payment_session.expired'], true)) {
            return response()->noContent();
        }
        $id = $request->input('data.payment_session_id');
        if (! is_string($id) || strlen($id) > 80) {
            return response()->noContent();
        }
        $consultation = DB::table('consultation_payments')->where('session_id', $id)->first();
        if ($consultation) {
            if (! $paid->enabled()) {
                return response()->noContent(503);
            }
            try {
                $paid->reconcile($consultation->consultation_id);
            } catch (XenditUnavailable|HttpException) {
                return response()->noContent(503);
            }

            return response()->noContent();
        }
        $row = DB::table('patient_payment_preferences')->where('session_id', $id)->first();
        if (! $row) {
            // A callback may arrive before the local session ID has been persisted.
            return response()->noContent(503);
        }
        $patient = User::find($row->user_id);
        if ($patient && $patient->role === 'patient' && $patient->email_verified_at !== null) {
            try {
                // Treat callbacks as signals only; use the authenticated provider API to verify.
                $methods->sync($patient);
            } catch (XenditUnavailable) {
                return response()->noContent(503);
            }
        }

        return response()->noContent();
    }
}

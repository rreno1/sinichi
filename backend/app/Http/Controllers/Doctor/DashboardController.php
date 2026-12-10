<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\ConsultationWorkflow;
use App\Services\Payments\PaidConsultations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ConsultationWorkflow $workflow, PaidConsultations $payments): View
    {
        abort_unless($request->user()?->role === 'doctor' && $request->user()?->email_verified_at !== null, 403);

        $application = DB::table('doctor_applications')->where('user_id', $request->user()->id)->first();
        abort_unless($application, 403);

        if ($workflow->enabled() && $workflow->eligible($request->user())) {
            $paidEnabled = $payments->enabled();

            return view('sinichi::consultations.index', $workflow->workspace($request->user()) + [
                'isDoctor' => true,
                'paidEnabled' => $paidEnabled,
                'fee' => $paidEnabled ? $payments->fee() : 0,
            ]);
        }

        return view('sinichi::doctors.dashboard', ['application' => $application]);
    }
}

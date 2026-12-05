<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\OperationsAccess;
use App\Services\Payments\SettlementReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, OperationsAccess $access): View
    {
        $verification = $access->allows($request->user(), 'verification');
        $billing = $access->allows($request->user(), 'billing') && app(SettlementReview::class)->enabled();
        $pending = $verification ? DB::table('doctor_applications')->where('status', 'pending_review')->count() : null;
        $payments = $billing ? DB::table('consultation_payments')->whereIn('state', ['creating', 'awaiting_authorization', 'capture_requested', 'release_requested', 'release_pending', 'failed'])->count() : null;
        $reviews = $billing ? DB::table('doctor_earnings')->where('state', 'sandbox_pending_settlement')->count() : null;

        return view('sinichi::staff.dashboard', compact('verification', 'billing', 'pending', 'payments', 'reviews'));
    }
}

<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\OperationsAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, OperationsAccess $access): View
    {
        $verification = $access->allows($request->user(), 'verification');
        $pending = $verification ? DB::table('doctor_applications')->where('status', 'pending_review')->count() : null;

        return view('sinichi::staff.dashboard', compact('verification', 'pending'));
    }
}

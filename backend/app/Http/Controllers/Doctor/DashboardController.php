<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless($request->user()?->role === 'doctor' && $request->user()?->email_verified_at !== null, 403);

        $application = DB::table('doctor_applications')->where('user_id', $request->user()->id)->first();
        abort_unless($application, 403);

        return view('sinichi::doctors.dashboard', ['application' => $application]);
    }
}

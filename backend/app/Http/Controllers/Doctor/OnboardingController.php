<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $application = $this->eligible($request)->first();
        abort_unless($application, 403);
        if ($application->onboarded_at !== null) {
            return to_route('doctor.dashboard');
        }

        return view('sinichi::doctors.onboarding');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['orientation' => ['accepted'], 'privacy' => ['accepted'], 'completion' => ['accepted']]);
        $application = $this->eligible($request)->first();
        abort_unless($application, 403);
        if ($application->onboarded_at !== null) {
            return to_route('doctor.dashboard');
        }
        $updated = $this->eligible($request)->whereNull('onboarded_at')->update(['onboarded_at' => now(), 'updated_at' => now()]);
        if ($updated !== 1) {
            abort_unless($this->eligible($request)->whereNotNull('onboarded_at')->exists(), 409);
        }

        return to_route('doctor.dashboard')->with('status', 'Orientation completed. Your dashboard shows the available consulting options.');
    }

    private function eligible(Request $request)
    {
        return DB::table('doctor_applications')->where('user_id', $request->user()->id)->where('status', 'approved')
            ->where('license_expires_on', '>=', now()->toDateString());
    }
}

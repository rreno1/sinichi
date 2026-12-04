<?php

namespace App\Http\Controllers\Patient;

use App\Http\Controllers\Controller;
use App\Services\CoveragePreferences;
use App\Services\PatientMedicalProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CoverageController extends Controller
{
    public function show(Request $request, CoveragePreferences $coverage, PatientMedicalProfile $profiles): View|RedirectResponse
    {
        abort_unless($coverage->enabled(), 404);
        if (! $profiles->latest($request->user())) {
            return to_route('onboarding');
        }

        return view('sinichi::patients.coverage', ['preference' => $coverage->preference($request->user())]);
    }

    public function save(Request $request, CoveragePreferences $coverage, PatientMedicalProfile $profiles): RedirectResponse
    {
        abort_unless($coverage->enabled(), 404);
        abort_unless($profiles->latest($request->user()), 403);
        $data = $request->validate(['interested' => ['required', 'boolean']]);
        $coverage->save($request->user(), (bool) $data['interested']);

        return to_route('dashboard')->with('status', 'Coverage preference saved. No insurance benefit has been applied.');
    }
}

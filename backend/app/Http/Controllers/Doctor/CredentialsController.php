<?php

namespace App\Http\Controllers\Doctor;

use App\Http\Controllers\Controller;
use App\Services\DoctorCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CredentialsController extends Controller
{
    public function show(Request $request): View
    {
        abort_unless(DB::table('doctor_applications')->where('user_id', $request->user()->id)
            ->where('status', 'credentials_required')->exists(), 409);

        return view('sinichi::doctors.credentials', ['documents' => DoctorCredentials::DOCUMENTS, 'required' => DoctorCredentials::REQUIRED]);
    }

    public function store(Request $request, DoctorCredentials $credentials): RedirectResponse
    {
        $rules = [
            'license_number' => ['required', 'string', 'regex:/\A(?=[0-9]*[1-9])[0-9]{1,12}\z/'],
            'license_expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'specialty' => ['required', 'string', 'max:120'],
            'practice_address' => ['required', 'string', 'max:250'],
            'phone' => ['required', 'string', 'max:30', 'regex:/\A\+?(?=(?:[^0-9]*[0-9]){7,15}[^0-9]*\z)[0-9() .-]+\z/'],
            'years_practicing' => ['required', 'integer', 'min:0', 'max:80'],
            'attestation' => ['accepted'],
        ];
        foreach (DoctorCredentials::DOCUMENTS as $kind => $label) {
            $rules['evidence_'.$kind] = [
                in_array($kind, DoctorCredentials::REQUIRED, true) ? 'required' : 'nullable',
                'file', 'mimes:pdf', 'extensions:pdf', 'max:1024',
            ];
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return back()->withErrors($validator);
        }

        $profile = $validator->safe()->only(['license_number', 'license_expires_on', 'specialty', 'practice_address', 'phone', 'years_practicing']);
        $profile['license_number'] = ltrim($profile['license_number'], '0') ?: '0';
        $documents = [];
        foreach (DoctorCredentials::DOCUMENTS as $kind => $label) {
            if ($request->hasFile('evidence_'.$kind)) {
                $documents[$kind] = $request->file('evidence_'.$kind);
            }
        }

        if (! $credentials->submit($request->user(), $profile, $documents)) {
            return to_route('doctor.dashboard')->withErrors(['application' => 'This application cannot be submitted again or the license is already associated with an application. Contact the administrator.']);
        }

        return to_route('doctor.dashboard')->with('status', 'Application submitted for administrative review.');
    }
}

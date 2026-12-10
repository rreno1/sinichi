<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\PasswordByteLimit;
use App\Services\DoctorCredentials;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DoctorReviewController extends Controller
{
    public function index(): View
    {
        $applications = DB::table('doctor_applications')->join('users', 'users.id', '=', 'doctor_applications.user_id')
            ->select('doctor_applications.user_id', 'doctor_applications.status', 'doctor_applications.submitted_at', 'users.name')
            ->whereNotNull('submitted_at')->orderByDesc('submitted_at')->paginate(25);

        return view('sinichi::admin.doctors', compact('applications'));
    }

    public function show(Request $request, User $doctor): View
    {
        abort_unless($doctor->role === 'doctor', 404);
        $application = DB::table('doctor_applications')->where('user_id', $doctor->id)->whereNotNull('submitted_at')->first();
        abort_unless($application, 404);
        $profile = json_decode(Crypt::decryptString($application->professional_profile), true, flags: JSON_THROW_ON_ERROR);
        $documents = DB::table('doctor_credentials')->where('user_id', $doctor->id)->get(['id', 'kind', 'size']);
        $decisions = DB::table('doctor_application_decisions')->where('user_id', $doctor->id)->orderByDesc('id')->get();

        $this->audit($request, $doctor, 'application_viewed');

        return view('sinichi::admin.doctor-review', compact('doctor', 'application', 'profile', 'documents', 'decisions'));
    }

    public function evidence(Request $request, User $doctor, int $credential): Response
    {
        abort_unless($doctor->role === 'doctor', 404);
        $document = DB::table('doctor_credentials')->where('user_id', $doctor->id)->where('id', $credential)->first();
        abort_unless($document, 404);

        $contents = Crypt::decryptString($document->encrypted_contents);
        $this->audit($request, $doctor, 'evidence_downloaded', $credential);

        return response($contents, 200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="credential-'.$document->id.'.pdf"',
        ]);
    }

    public function decide(Request $request, User $doctor, DoctorCredentials $credentials): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'password' => ['required', 'string', new PasswordByteLimit],
            'license_checked' => ['sometimes', 'accepted'],
            'identity_checked' => ['sometimes', 'accepted'],
            'documents_checked' => ['sometimes', 'accepted'],
        ]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Confirm your current password.']);
        }
        $checks = [];
        foreach (['license_checked', 'identity_checked', 'documents_checked'] as $key) {
            $checks[$key] = $request->boolean($key);
        }
        if (! $credentials->decide($request->user(), $doctor, $data['decision'], $checks)) {
            return back()->withErrors(['decision' => 'Decision not recorded. Confirm all required checks, a valid license and a pending application.']);
        }

        return to_route('admin.doctors.show', $doctor)->with('status', 'Review decision recorded.');
    }

    private function audit(Request $request, User $doctor, string $action, ?int $credential = null): void
    {
        DB::table('doctor_review_access')->insert([
            'reviewer_id' => $request->user()->id,
            'doctor_id' => $doctor->id,
            'credential_id' => $credential,
            'action' => $action,
            'created_at' => now(),
        ]);
    }
}

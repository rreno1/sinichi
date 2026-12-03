<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use Illuminate\Http\Request;

class PatientController extends Controller {
    public function profile(Request $request) {
        $user=$request->user();
        return response()->json([
            'profile'=>$user->patientProfile()->first(),
            'coverages'=>$user->coverages()->latest()->get(),
            'dependents'=>$user->dependents()->latest()->get(),
        ]);
    }
    public function onboard(Request $request) {
        $data=$request->validate([
            'birth_date'=>'required|date_format:Y-m-d|before:today',
            'phone'=>'required|string|max:30',
            'address'=>'required|string|max:500',
            'consent'=>'accepted',
        ]);
        unset($data['consent']);
        $profile=PatientProfile::updateOrCreate(['user_id'=>$request->user()->id],$data+['consented_at'=>now()]);
        return response()->json(['profile'=>$profile]);
    }
}

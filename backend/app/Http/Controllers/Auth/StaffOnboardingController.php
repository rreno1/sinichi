<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class StaffOnboardingController extends Controller {
    public function store(Request $request) {
        $user=$request->user();
        abort_if($user->onboardingComplete(),409,'Onboarding already completed.');
        $data=$request->validate([
            'phone'=>'required|string|max:30',
            'department'=>'required|string|max:150',
            'professional_registration'=>[$user->role==='doctor'?'required':'prohibited','nullable','string','max:100'],
            'acknowledgment'=>'accepted',
        ]);
        unset($data['acknowledgment']);
        $user->staffProfile()->create($data+['acknowledged_at'=>now()]);
        return response()->json(['user'=>$user->fresh()->accountSummary()],201);
    }
}

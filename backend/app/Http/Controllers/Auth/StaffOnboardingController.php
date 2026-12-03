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
        return \Illuminate\Support\Facades\DB::transaction(function()use($user,$data){
            $user=\App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($user->account_status==='active'&&!$user->onboardingComplete(),409,'Account unavailable or already onboarded.');
            $user->staffProfile()->create($data+['acknowledged_at'=>now()]);
            return response()->json(['user'=>$user->fresh()->accountSummary()],201);
        },3);
    }
}

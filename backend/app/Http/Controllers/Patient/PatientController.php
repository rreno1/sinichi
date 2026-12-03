<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
class PatientController extends Controller {
    public function profile(Request $r){
        return response()->json(['profile'=>$r->user()->patientProfile()->first(),'coverages'=>$r->user()->coverages()->where('payer','philhealth')->get()]);
    }
    public function onboard(Request $r){
        $data=$r->validate(['birth_date'=>'required|date_format:Y-m-d|before:today','phone'=>'required|string|max:30','address'=>'required|string|max:500','consent'=>'accepted']);
        unset($data['consent']);
        return DB::transaction(function()use($r,$data){
            $user=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $profile=$user->patientProfile()->first();
            abort_if($profile && $profile->birth_date!==$data['birth_date'] && $user->identityVerification()->whereIn('status',['pending','approved'])->exists(),409,'Verified birth date requires staff-assisted correction.');
            return response()->json(['profile'=>PatientProfile::updateOrCreate(['user_id'=>$user->id],$data+['consented_at'=>now()])]);
        });
    }
}

<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use App\Models\Coverage;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PatientController extends Controller {
    public function profile(Request $r) {
        $id=$r->user()->id;
        return response()->json(['profile'=>PatientProfile::where('user_id',$id)->first(),'coverages'=>Coverage::where('user_id',$id)->get()]);
    }
    public function onboard(Request $r) {
        $id=$r->user()->id;
        $data=$r->validate(['birth_date'=>'required|date_format:Y-m-d|before:today','phone'=>'required|string|max:30','consent'=>'accepted']);
        unset($data['consent']);
        $profile=PatientProfile::updateOrCreate(['user_id'=>$id],$data+['consented_at'=>now()]);
        return response()->json(['profile'=>$profile]);
    }
    public function coverage(Request $r) {
        $id=$r->user()->id;
        $data=$r->validate(['payer'=>['required',Rule::in(['philhealth','hmo','government_employee_hmo'])],'member_number'=>'required|string|max:100']);
        return response()->json(Coverage::create($data+['user_id'=>$id])->fresh(),201);
    }
}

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

class EncounterController extends Controller {
    public function encounters(Request $r) {
        $id=$r->user()->id;
        return Encounter::where('user_id',$id)->latest()->paginate(20);
    }
    public function requestCare(Request $r) {
        $id=$r->user()->id;
        abort_unless(PatientProfile::where('user_id',$id)->exists(),422,'Complete onboarding first.');
        $data=$r->validate(['service'=>['required',Rule::in(['telehealth','after_hours'])],'concern'=>'required|string|max:2000','coverage_id'=>['nullable',Rule::exists('coverages','id')->where('user_id',$id)]]);
        $encounter=DB::transaction(function () use ($id,$data) {
            User::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if(Encounter::where('user_id',$id)->whereIn('status',['queued','assigned'])->exists(),409,'An active request already exists.');
            return Encounter::create($data+['user_id'=>$id])->fresh();
        });
        return response()->json($encounter,201);
    }
}

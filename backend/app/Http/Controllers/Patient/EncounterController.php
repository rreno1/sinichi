<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EncounterController extends Controller {
    public function encounters(Request $request) {
        return $request->user()->encounters()->with('assistanceRequests:id,encounter_id,program,status')->latest()->paginate(20);
    }
    public function requestCare(Request $request) {
        $id=$request->user()->id;
        $profile=$request->user()->patientProfile()->first();
        abort_unless($profile && $profile->address,422,'Complete onboarding first.');
        $data=$request->validate([
            'service'=>['required',Rule::in(['telehealth','after_hours'])],
            'concern'=>'required|string|max:2000',
            'current_location'=>'required|string|max:500',
            'coverage_id'=>['nullable',Rule::exists('coverages','id')->where('user_id',$id)],
            'dependent_id'=>['nullable',Rule::exists('dependents','id')->where('user_id',$id)],
            'assistance_program'=>['nullable',Rule::in(['aics','maifip','pcso','lgu'])],
        ]);
        abort_if(!empty($data['dependent_id']) && !empty($data['coverage_id']),422,'Dependent coverage must be verified by the billing team.');
        $program=$data['assistance_program']??null;
        unset($data['assistance_program']);
        $encounter=DB::transaction(function () use ($id,$data,$program) {
            $user=User::whereKey($id)->lockForUpdate()->firstOrFail();
            $active=$user->encounters()->whereIn('status',['queued','assigned']);
            if (!empty($data['dependent_id'])) {
                $user->dependents()->whereKey($data['dependent_id'])->lockForUpdate()->firstOrFail();
                $active->where('dependent_id',$data['dependent_id']);
            } else $active->whereNull('dependent_id');
            abort_if($active->exists(),409,'An active request already exists for this patient.');
            if (!empty($data['coverage_id'])) $user->coverages()->whereKey($data['coverage_id'])->lockForUpdate()->firstOrFail();
            $encounter=Encounter::create($data+['user_id'=>$id]);
            if ($program) $encounter->assistanceRequests()->create(['program'=>$program]);
            return $encounter->fresh()->load('assistanceRequests');
        });
        return response()->json($encounter,201);
    }
}

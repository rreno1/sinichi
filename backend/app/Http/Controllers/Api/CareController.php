<?php
namespace App\Http\Controllers\Api;
use App\Models\PatientProfile;
use App\Models\Coverage;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CareController {
    private function patient(Request $r): int {
        abort_unless($r->user()->role === 'patient', 403);
        return $r->user()->id;
    }
    public function profile(Request $r) {
        $id=$this->patient($r);
        return response()->json(['profile'=>PatientProfile::where('user_id',$id)->first(),'coverages'=>Coverage::where('user_id',$id)->get()]);
    }
    public function onboard(Request $r) {
        $id=$this->patient($r);
        $data=$r->validate(['birth_date'=>'required|date_format:Y-m-d|before:today','phone'=>'required|string|max:30','consent'=>'accepted']);
        unset($data['consent']);
        $profile=PatientProfile::updateOrCreate(['user_id'=>$id],$data+['consented_at'=>now()]);
        return response()->json(['profile'=>$profile]);
    }
    public function coverage(Request $r) {
        $id=$this->patient($r);
        $data=$r->validate(['payer'=>['required',Rule::in(['philhealth','hmo','government_employee_hmo'])],'member_number'=>'required|string|max:100']);
        return response()->json(Coverage::create($data+['user_id'=>$id])->fresh(),201);
    }
    public function encounters(Request $r) {
        $id=$this->patient($r);
        return Encounter::where('user_id',$id)->latest()->paginate(20);
    }
    public function requestCare(Request $r) {
        $id=$this->patient($r);
        abort_unless(PatientProfile::where('user_id',$id)->exists(),422,'Complete onboarding first.');
        $data=$r->validate(['service'=>['required',Rule::in(['telehealth','after_hours'])],'concern'=>'required|string|max:2000','coverage_id'=>['nullable',Rule::exists('coverages','id')->where('user_id',$id)]]);
        $encounter=DB::transaction(function () use ($id,$data) {
            User::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if(Encounter::where('user_id',$id)->whereIn('status',['queued','assigned'])->exists(),409,'An active request already exists.');
            return Encounter::create($data+['user_id'=>$id])->fresh();
        });
        return response()->json($encounter,201);
    }
    public function csrQueue(Request $r) {
        abort_unless($r->user()->role==='csr',403);
        return Encounter::where('status','queued')->orWhere(fn($q)=>$q->where('status','assigned')->where('csr_id',$r->user()->id))
            ->select('id','service','status','created_at')->oldest()->paginate(20);
    }
    public function claim(Request $r, int $id) {
        abort_unless($r->user()->role==='csr',403);
        $updated=Encounter::whereKey($id)->where('status','queued')->whereNull('csr_id')->update(['csr_id'=>$r->user()->id,'status'=>'assigned']);
        abort_unless($updated===1,409,'Request is no longer available.');
        $encounter=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->firstOrFail();
        $patient=User::findOrFail($encounter->user_id);
        $profile=PatientProfile::where('user_id',$patient->id)->firstOrFail();
        return response()->json(['encounter'=>$encounter,'patient'=>['name'=>$patient->name,'phone'=>$profile->phone,'birth_date'=>$profile->birth_date]]);
    }
    public function billingQueue(Request $r) {
        abort_unless($r->user()->role==='billing',403);
        return Encounter::where('billing_status','pending')->select('id','service','coverage_id','billing_status','created_at')->oldest()->paginate(20);
    }
}

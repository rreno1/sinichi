<?php
namespace App\Http\Controllers\CSR;
use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use App\Models\Coverage;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CsrController extends Controller {
    public function csrQueue(Request $r) {
        return Encounter::where('status','queued')->orWhere(fn($q)=>$q->where('status','assigned')->where('csr_id',$r->user()->id))
            ->select('id','service','status','created_at')->oldest()->paginate(20);
    }
    public function claim(Request $r, int $id) {
        $updated=Encounter::whereKey($id)->where('status','queued')->whereNull('csr_id')->update(['csr_id'=>$r->user()->id,'status'=>'assigned']);
        abort_unless($updated===1,409,'Request is no longer available.');
        $encounter=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->firstOrFail();
        $patient=User::findOrFail($encounter->user_id);
        $profile=PatientProfile::where('user_id',$patient->id)->firstOrFail();
        return response()->json(['encounter'=>$encounter,'patient'=>['name'=>$patient->name,'phone'=>$profile->phone,'birth_date'=>$profile->birth_date]]);
    }
    public function show(Request $r, int $id) {
        $encounter=Encounter::whereKey($id)->where('csr_id',$r->user()->id)->firstOrFail();
        $patient=User::findOrFail($encounter->user_id);
        $profile=PatientProfile::where('user_id',$patient->id)->firstOrFail();
        return response()->json(['encounter'=>$encounter,'patient'=>['name'=>$patient->name,'phone'=>$profile->phone,'birth_date'=>$profile->birth_date]]);
    }
}

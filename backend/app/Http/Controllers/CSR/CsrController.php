<?php
namespace App\Http\Controllers\CSR;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
use Illuminate\Http\Request;

class CsrController extends Controller {
    public function csrQueue(Request $request) {
        return Encounter::where('status','queued')->orWhere(fn($q)=>$q->where('status','assigned')->where('csr_id',$request->user()->id))
            ->select('id','service','status','created_at')->oldest()->paginate(20);
    }
    public function claim(Request $request,int $id) {
        $updated=Encounter::whereKey($id)->where('status','queued')->whereNull('csr_id')->update(['csr_id'=>$request->user()->id,'status'=>'assigned']);
        abort_unless($updated===1,409,'Request is no longer available.');
        return $this->show($request,$id);
    }
    public function show(Request $request,int $id) {
        $encounter=Encounter::whereKey($id)->where('csr_id',$request->user()->id)->where('status','assigned')
            ->with(['user.patientProfile','dependent','coverage:id,payer,provider_name,verification_status','assistanceRequests:id,encounter_id,program,status'])->firstOrFail();
        $user=$encounter->user;
        $profile=$user->patientProfile;
        $dependent=$encounter->dependent;
        return response()->json([
            'encounter'=>[
                'id'=>$encounter->id,'service'=>$encounter->service,'concern'=>$encounter->concern,
                'current_location'=>$encounter->current_location,'billing_status'=>$encounter->billing_status,
                'coverage'=>$encounter->coverage,'assistance_requests'=>$encounter->assistanceRequests,
            ],
            'patient'=>['name'=>$dependent?->name??$user->name,'birth_date'=>$dependent?->birth_date??$profile?->birth_date,
                'phone'=>$profile?->phone,'contact_name'=>$user->name,'relationship'=>$dependent?->relationship],
        ]);
    }
}

<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{DoctorAvailability,DoctorShift,User};
use App\Services\DispatchService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DoctorScheduleController extends Controller {
    public function index(){
        return response()->json(['doctors'=>User::where('role','doctor')->where('account_status','active')->select('id','name')->with('doctorAvailability:doctor_id,credential_reviewed_at')->orderBy('name')->get(),
            'shifts'=>DoctorShift::with('doctor:id,name')->where('ends_at','>',now())->orderBy('starts_at')->limit(100)->get()]);
    }
    public function verify(Request $r,int $id,DispatchService $dispatch){
        $r->validate(['confirmed'=>'accepted']);
        return $dispatch->transaction(function()use($r,$id){
            $doctor=User::where('role','doctor')->where('account_status','active')->findOrFail($id);
            abort_unless($doctor->onboardingComplete(),422,'Doctor onboarding is incomplete.');
            $availability=DoctorAvailability::updateOrCreate(['doctor_id'=>$id],['credential_reviewed_at'=>now(),'reviewed_by'=>$r->user()->id]);
            return response()->json(['verified'=>true]);
        });
    }
    public function store(Request $r,DispatchService $dispatch){
        $data=$r->validate(['doctor_id'=>'required|integer','starts_at'=>'required|date|after_or_equal:now','ends_at'=>'required|date|after:starts_at','fee_centavos'=>'required|integer|min:0|max:10000000']);
        return $dispatch->transaction(function()use($r,$data){
            User::where('role','doctor')->where('account_status','active')->findOrFail($data['doctor_id']);
            $start=Carbon::parse($data['starts_at'])->utc();$end=Carbon::parse($data['ends_at'])->utc();
            abort_if($start->diffInMinutes($end)<5||$start->diffInHours($end)>24,422,'Shift must last 5 minutes to 24 hours.');
            abort_if(DoctorShift::where('doctor_id',$data['doctor_id'])->where('starts_at','<',$end)->where('ends_at','>',$start)->exists(),409,'Overlapping shift.');
            return response()->json(DoctorShift::create(['doctor_id'=>$data['doctor_id'],'starts_at'=>$start,'ends_at'=>$end,'fee_centavos'=>$data['fee_centavos'],'created_by'=>$r->user()->id]),201);
        });
    }
}

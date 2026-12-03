<?php
namespace App\Http\Controllers\Doctor;
use App\Http\Controllers\Controller;
use App\Models\DoctorEarning;
use Illuminate\Http\Request;
class EarningsController extends Controller{
    public function index(Request $r){
        $query=DoctorEarning::where('doctor_id',$r->user()->id);
        return response()->json(['total_centavos'=>(int)(clone $query)->sum('amount_centavos'),'pending_centavos'=>(int)(clone $query)->whereDoesntHave('payout')->sum('amount_centavos'),'entries'=>$query->with('payout')->latest('id')->paginate(20)->through(fn($e)=>$e->summary()),'demo_only'=>true]);
    }
}

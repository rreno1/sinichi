<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\SelfPayRate;
use App\Services\DispatchService;
use Illuminate\Http\Request;
class SelfPayRateController extends Controller{
    public function index(){return SelfPayRate::latest('id')->paginate(20);}
    public function store(Request $r,DispatchService $dispatch){
        $d=$r->validate(['amount_centavos'=>'required|integer|min:0|max:10000000','password'=>'required|string|max:255|current_password:web','confirmed'=>'accepted']);
        return $dispatch->transaction(fn()=>response()->json(SelfPayRate::create(['amount_centavos'=>$d['amount_centavos'],'created_by'=>$r->user()->id]),201));
    }
}

<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class CoverageController extends Controller {
    public function store(Request $r){
        $data=$r->validate(['payer'=>'required|in:philhealth','member_number'=>'required|string|max:100']);
        return DB::transaction(function()use($r,$data){
            $user=\App\Models\User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_if($user->coverages()->where('payer','philhealth')->exists(),409,'PhilHealth membership already registered.');
            return response()->json($user->coverages()->create($data+['provider_name'=>'PhilHealth'])->fresh(),201);
        });
    }
    public function update(Request $r,int $id){
        $data=$r->validate(['payer'=>'required|in:philhealth','member_number'=>'required|string|max:100']);
        return DB::transaction(function()use($r,$data,$id){
            $user=\App\Models\User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            abort_if($user->identityVerification()->where('coverage_id',$id)->whereIn('status',['pending','approved'])->exists(),409,'Identity details are locked during and after verification.');
            $c=$r->user()->coverages()->where('payer','philhealth')->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($c->encounters()->exists(),409,'Contact staff to correct a membership linked to an encounter.');
            abort_if($c->verification_status==='verified',409,'Contact staff to correct verified membership.');
            $c->fill($data);$c->verification_status='unverified';$c->save();
            return response()->json($c);
        });
    }
}

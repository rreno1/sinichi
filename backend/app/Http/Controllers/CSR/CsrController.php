<?php
namespace App\Http\Controllers\CSR;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
class CsrController extends Controller {
    public function csrQueue(\Illuminate\Http\Request $r){
        return Encounter::where('service','telehealth')->whereIn('status',['queued','offered','reserved','consulting','completed'])
            ->whereNotNull('coverage_id')->whereIn('billing_status',['pending','draft'])->where(fn($q)=>$q->whereNull('csr_id')->orWhere('csr_id',$r->user()->id))->select('id','service','status','billing_status','created_at')->oldest()->paginate(20);
    }
}

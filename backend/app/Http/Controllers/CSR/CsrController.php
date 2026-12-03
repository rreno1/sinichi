<?php
namespace App\Http\Controllers\CSR;
use App\Http\Controllers\Controller;
use App\Models\Encounter;
class CsrController extends Controller {
    public function csrQueue(){
        return Encounter::where('service','telehealth')->whereIn('status',['queued','offered','reserved','consulting','completed'])
            ->where('billing_status','pending')->select('id','service','status','billing_status','created_at')->oldest()->paginate(20);
    }
}

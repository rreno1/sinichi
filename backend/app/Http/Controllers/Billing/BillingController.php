<?php
namespace App\Http\Controllers\Billing;
use App\Http\Controllers\Controller;
use App\Models\PatientProfile;
use App\Models\Coverage;
use App\Models\Encounter;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BillingController extends Controller {
    public function billingQueue(Request $r) {
        return Encounter::where('billing_status','pending')->select('id','service','coverage_id','billing_status','created_at')->oldest()->paginate(20);
    }
}

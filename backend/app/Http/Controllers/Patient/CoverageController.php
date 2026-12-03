<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CoverageController extends Controller {
    private function validated(Request $request): array {
        return $request->validate([
            'payer'=>['required',Rule::in(['philhealth','hmo','government_employee_hmo'])],
            'provider_name'=>['nullable','required_unless:payer,philhealth','string','max:150'],
            'member_number'=>'required|string|max:100',
            'plan_name'=>'nullable|string|max:150',
            'expires_on'=>'nullable|date_format:Y-m-d',
        ]);
    }
    public function store(Request $request) {
        $data=$this->validated($request);
        if ($data['payer']==='philhealth') $data['provider_name']='PhilHealth';
        $coverage=$request->user()->coverages()->make($data);
        $coverage->save();
        return response()->json($coverage->fresh(),201);
    }
    public function update(Request $request, int $id) {
        $data=$this->validated($request);
        if ($data['payer']==='philhealth') $data['provider_name']='PhilHealth';
        $coverage=DB::transaction(function () use ($request,$id,$data) {
            $coverage=$request->user()->coverages()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($coverage->encounters()->exists(),409,'Coverage linked to an encounter cannot be edited. Add a new membership record.');
            $coverage->fill($data);
            $coverage->verification_status='unverified';
            $coverage->save();
            return $coverage;
        });
        return response()->json($coverage);
    }
}

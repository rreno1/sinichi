<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DependentController extends Controller {
    private function validated(Request $request): array {
        $data=$request->validate([
            'name'=>'required|string|max:150',
            'birth_date'=>'required|date_format:Y-m-d|before_or_equal:today',
            'relationship'=>['required',Rule::in(['child','parent','spouse','other'])],
            'authority'=>'accepted',
        ]);
        unset($data['authority']);
        return $data+['authority_declared_at'=>now()];
    }
    public function store(Request $request) {
        $data=$this->validated($request);
        abort_unless($request->user()->patientProfile()->exists(),422,'Complete onboarding first.');
        return response()->json($request->user()->dependents()->create($data),201);
    }
    public function update(Request $request,int $id) {
        $data=$this->validated($request);
        $dependent=DB::transaction(function () use ($request,$id,$data) {
            $dependent=$request->user()->dependents()->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if($dependent->encounters()->exists(),409,'A dependent linked to an encounter requires staff-assisted corrections.');
            $dependent->update($data);
            return $dependent;
        });
        return response()->json($dependent);
    }
}

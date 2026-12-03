<?php
namespace App\Http\Controllers\Patient;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ClinicalAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class HealthProfileController extends Controller{
    public function show(Request $r,ClinicalAudit $audit){
        return DB::transaction(function()use($r,$audit){
            $u=$r->user();$profile=$u->healthProfile()->first();
            $audit->record($u->id,$u->id,null,'health_profile_viewed',$profile?->version);
            return response()->json(['profile'=>$profile]);
        });
    }
    public function store(Request $r,ClinicalAudit $audit){
        $data=$r->validate(['version'=>'required|integer|min:0','allergies'=>'present|nullable|string|max:3000','conditions'=>'present|nullable|string|max:3000','medications'=>'present|nullable|string|max:3000','history'=>'present|nullable|string|max:3000']);
        return DB::transaction(function()use($r,$data,$audit){
            $u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $profile=$u->healthProfile()->first();
            abort_unless((int)($profile?->version??0)===(int)$data['version'],409,'Health profile changed. Reload.');
            $data['version']=(int)$data['version']+1;
            $profile=$u->healthProfile()->updateOrCreate([],$data);
            $audit->record($u->id,$u->id,null,'health_profile_saved',$profile->version);
            return response()->json(['profile'=>$profile]);
        },3);
    }
}

<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class ClinicalAudit{
    public function record(int $actor,int $patient,?int $encounter,string $action,?int $version=null):void{
        DB::table('clinical_access_logs')->insert(['actor_id'=>$actor,'patient_id'=>$patient,'encounter_id'=>$encounter,'action'=>$action,'version'=>$version,'created_at'=>now()]);
    }
}

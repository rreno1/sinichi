<?php
// Independent processes against a dedicated disposable MySQL schema. Never run against operational data.
require __DIR__.'/../../vendor/autoload.php';
$app=require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\{User,Encounter,DoctorShift,DoctorAvailability,SelfPayRate,IdentityVerification,PatientHealthProfile};
use App\Services\DispatchService;
use App\Http\Controllers\Patient\EncounterController;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

if(!app()->environment('testing')||config('database.default')!=='mysql'||DB::connection()->getDatabaseName()!=='sinichi_test'||config('database.connections.mysql.url')){
    throw new RuntimeException('Dedicated MySQL sinichi_test required.');
}
if(($argv[1]??'')==='worker'){
    $user=User::findOrFail((int)$argv[2]);
    $request=Request::create('/api/encounters','POST',[
        'service'=>'telehealth','concern'=>'Synthetic concurrency test','current_location'=>'Synthetic',
        'self_pay_rate_id'=>(int)$argv[3],'accept_price'=>true,
    ]);
    $request->setUserResolver(fn()=>$user);
    fgets(STDIN);
    $start=hrtime(true);
    try{$result=app(EncounterController::class)->requestCare($request,app(DispatchService::class));$status=$result->getStatusCode();}
    catch(HttpExceptionInterface $e){$status=$e->getStatusCode();}
    echo json_encode(['status'=>$status,'ms'=>round((hrtime(true)-$start)/1e6,2),'peak_bytes'=>memory_get_peak_usage(true)],JSON_THROW_ON_ERROR);
    exit;
}
if(User::exists())throw new RuntimeException('Concurrency fixture requires an empty disposable schema.');
$admin=User::factory()->admin()->onboarded()->create();
$doctor=User::factory()->doctor()->onboarded()->create();
$shift=DoctorShift::factory()->create(['doctor_id'=>$doctor->id,'created_by'=>$admin->id]);
DoctorAvailability::create(['doctor_id'=>$doctor->id,'online'=>true,'heartbeat_at'=>now(),'credential_reviewed_at'=>now(),'reviewed_by'=>$admin->id]);
$rate=SelfPayRate::factory()->create(['created_by'=>$admin->id]);
$patients=User::factory()->count(2)->onboarded()->create();
foreach($patients as $p){
    IdentityVerification::factory()->approved()->create(['user_id'=>$p->id,'coverage_id'=>null,'id_type'=>'national_id']);
    PatientHealthProfile::factory()->create(['user_id'=>$p->id]);
}
$children=[];
try{
    // Hold the dispatch row while both independent workers are released.
    DB::beginTransaction();
    DB::table('dispatch_locks')->where('id',1)->lockForUpdate()->first();
    foreach($patients as $p){
        $proc=proc_open([PHP_BINARY,__FILE__,'worker',(string)$p->id,(string)$rate->id],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($proc))throw new RuntimeException('Worker launch failed.');
        $children[]=[$proc,$pipes];
    }
    foreach($children as [$proc,$pipes]){fwrite($pipes[0],"go\n");fclose($pipes[0]);}
    usleep(250000);
    DB::commit();
    $results=[];
    foreach($children as [$proc,$pipes]){
        $stdout=stream_get_contents($pipes[1]);$stderr=stream_get_contents($pipes[2]);
        fclose($pipes[1]);fclose($pipes[2]);$exit=proc_close($proc);
        if($exit!==0)throw new RuntimeException('Worker failed: '.$stderr);
        $results[]=json_decode($stdout,true,512,JSON_THROW_ON_ERROR);
    }
    $children=[];
    $statuses=array_column($results,'status');sort($statuses);
    if($statuses!==[201,409]||Encounter::whereIn('status',Encounter::ACTIVE)->count()!==1||Encounter::where('doctor_id',$doctor->id)->where('status','offered')->count()!==1)throw new RuntimeException('Concurrent dispatch invariant failed.');
    echo json_encode(['workers'=>$results,'invariant'=>'one doctor, one offer'],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
    // Report query time and process peak on a small synthetic historical workload; no arbitrary latency threshold.
    $p=$patients->first();$now=now();
    $row=['user_id'=>$p->id,'service'=>'telehealth','concern'=>encrypt('Synthetic history'),'status'=>'completed','billing_status'=>'finalized','created_at'=>$now,'updated_at'=>$now];
    for($i=0;$i<10;$i++)DB::table('encounters')->insert(array_fill(0,100,$row));
    $request=Request::create('/api/care-status','GET');$request->setUserResolver(fn()=>$p);
    $durations=[];$queries=0;
    DB::listen(function()use(&$queries){$queries++;});
    for($i=0;$i<20;$i++){
        $start=hrtime(true);
        $response=app(EncounterController::class)->careStatus($request,app(DispatchService::class));
        $durations[]=(hrtime(true)-$start)/1e6;
        if(count($response->getData(true)['encounters'])>21)throw new RuntimeException('Unbounded status response.');
    }
    sort($durations);
    echo json_encode(['history_rows'=>1000,'samples'=>20,'p50_ms'=>round($durations[9],2),'p95_ms'=>round($durations[18],2),'query_count'=>$queries,'peak_bytes'=>memory_get_peak_usage(true)],JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR).PHP_EOL;
}finally{
    if(DB::transactionLevel()>0)DB::rollBack();
    foreach($children as [$proc,$pipes]){foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);if(is_resource($proc)){proc_terminate($proc);proc_close($proc);}}
}

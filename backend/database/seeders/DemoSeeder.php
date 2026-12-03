<?php
namespace Database\Seeders;
use App\Models\{User,PatientProfile,Coverage,StaffProfile,DoctorShift,DoctorAvailability,IdentityVerification,SelfPayRate};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DemoSeeder extends Seeder {
    public function run():void{
        if(!app()->environment(['local','testing']))throw new \RuntimeException('Demo accounts are development-only.');
        $password=config('demo.password');
        if(!is_string($password)||strlen($password)<12)throw new \RuntimeException('Set DEMO_PASSWORD to at least 12 characters before seeding.');
        DB::transaction(function()use($password){
            $users=[];
            foreach(['patient','csr','doctor','admin'] as $role){
                $user=User::where('email',$role.'@sinichi.test')->first()??User::factory()->{$role}()->create(['name'=>'Demo '.Str::title($role),'email'=>$role.'@sinichi.test','password'=>$password]);
                if($user->role!==$role)throw new \RuntimeException('Demo role mismatch.');
                $users[$role]=$user;
                if($role==='patient'){
                    if(!$user->patientProfile()->exists())PatientProfile::factory()->create(['user_id'=>$user->id]);
                    if(!$user->coverages()->where('payer','philhealth')->exists())Coverage::factory()->create(['user_id'=>$user->id,'member_number'=>'DEMO-PH-001']);
                }else if(!$user->staffProfile()->exists())StaffProfile::factory()->create(['user_id'=>$user->id,'professional_registration'=>$role==='doctor'?'DEMO-LICENSE':null]);
            }
            $coverage=$users['patient']->coverages()->where('payer','philhealth')->firstOrFail();
            if(!$users['patient']->identityVerification()->exists()){
                $coverage->verification_status='verified';$coverage->save();
                IdentityVerification::factory()->approved()->create(['user_id'=>$users['patient']->id,'coverage_id'=>$coverage->id,'reviewed_by'=>$users['admin']->id]);
            }
            if(!$users['patient']->healthProfile()->exists())\App\Models\PatientHealthProfile::factory()->create(['user_id'=>$users['patient']->id]);
            if(!SelfPayRate::exists())SelfPayRate::factory()->create(['created_by'=>$users['admin']->id]);
            DoctorAvailability::firstOrCreate(['doctor_id'=>$users['doctor']->id],['credential_reviewed_at'=>now(),'reviewed_by'=>$users['admin']->id,'online'=>false]);
            if(!$users['doctor']->doctorShifts()->where('ends_at','>',now())->exists())DoctorShift::factory()->create(['doctor_id'=>$users['doctor']->id,'created_by'=>$users['admin']->id]);
        });
    }
}

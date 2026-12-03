<?php
namespace Database\Seeders;
use App\Models\{User,PatientProfile,Coverage,Encounter,Dependent,StaffProfile};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class DemoSeeder extends Seeder {
    public function run(): void {
        if (!app()->environment(['local','testing'])) throw new \RuntimeException('Demo accounts are development-only.');
        $password=config('demo.password');
        if (!is_string($password) || strlen($password)<12) throw new \RuntimeException('Set DEMO_PASSWORD to at least 12 characters before seeding.');
        DB::transaction(function () use ($password) {
            foreach (['patient','csr','doctor','billing','admin'] as $role) {
                $email=$role.'@sinichi.test';
                $user=User::where('email',$email)->first();
                if (!$user) $user=User::factory()->{$role}()->create(['name'=>'Demo '.Str::title($role),'email'=>$email,'password'=>$password]);
                if ($user->role!==$role) throw new \RuntimeException('Demo account role mismatch.');
                if ($role==='patient') {
                    if (!PatientProfile::where('user_id',$user->id)->exists()) PatientProfile::factory()->create(['user_id'=>$user->id]);
                    $coverage=Coverage::where('user_id',$user->id)->where('payer','philhealth')->first();
                    if (!$coverage) $coverage=Coverage::factory()->create(['user_id'=>$user->id,'member_number'=>'DEMO-PH-001']);
                    if (!Encounter::where('user_id',$user->id)->exists()) {
                        $encounter=Encounter::factory()->create(['user_id'=>$user->id,'coverage_id'=>$coverage->id,'current_location'=>'Synthetic location']);
                        $encounter->assistanceRequests()->create(['program'=>'aics']);
                    }
                    if (!$user->dependents()->exists()) Dependent::factory()->create(['user_id'=>$user->id]);
                } else {
                    if (!$user->staffProfile()->exists()) StaffProfile::factory()->create(['user_id'=>$user->id,'professional_registration'=>$role==='doctor'?'DEMO-LICENSE':null]);
                }
            }
        });
    }
}

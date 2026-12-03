<?php
namespace Database\Factories;
use App\Models\{Coverage,User};
use Illuminate\Database\Eloquent\Factories\Factory;
class IdentityVerificationFactory extends Factory {
    public function definition():array{return ['user_id'=>User::factory()->patient()->onboarded(),'coverage_id'=>Coverage::factory(),'status'=>'pending','version'=>1,'acknowledged_at'=>now()];}
    public function approved():static{return $this->state(['status'=>'approved','reviewed_at'=>now(),'membership_reference'=>'SYNTHETIC-ONLY']);}
}

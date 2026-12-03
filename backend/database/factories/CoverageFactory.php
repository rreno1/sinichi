<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class CoverageFactory extends Factory {
    public function definition(): array { return ['user_id'=>User::factory()->patient(),'payer'=>'philhealth','provider_name'=>'PhilHealth','member_number'=>'DEMO-'.fake()->uuid(),'verification_status'=>'unverified']; }
}

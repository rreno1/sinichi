<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class DoctorShiftFactory extends Factory {
    public function definition():array{return ['doctor_id'=>User::factory()->doctor()->onboarded(),'created_by'=>User::factory()->admin()->onboarded(),'starts_at'=>now()->subMinutes(5),'ends_at'=>now()->addHours(2),'fee_centavos'=>0];}
}

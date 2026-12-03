<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class PatientProfileFactory extends Factory {
    public function definition(): array { return ['user_id'=>User::factory()->patient(),'birth_date'=>'1990-01-01','phone'=>'00000000000','consented_at'=>now()]; }
}

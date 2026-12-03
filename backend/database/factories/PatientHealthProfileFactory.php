<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class PatientHealthProfileFactory extends Factory{
    public function definition():array{return ['user_id'=>User::factory()->patient()->onboarded(),'allergies'=>'Synthetic example only','conditions'=>'Not reported','medications'=>'Not reported','history'=>'Synthetic demonstration','version'=>1];}
}

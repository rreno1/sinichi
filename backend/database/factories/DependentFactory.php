<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class DependentFactory extends Factory {
    public function definition(): array {
        return ['user_id'=>User::factory()->patient(),'name'=>'Demo Dependent','birth_date'=>'2015-01-01','relationship'=>'child','authority_declared_at'=>now()];
    }
}

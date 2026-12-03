<?php
namespace Database\Factories;
use App\Models\Encounter;
use Illuminate\Database\Eloquent\Factories\Factory;
class AssistanceRequestFactory extends Factory {
    public function definition(): array {
        return ['encounter_id'=>Encounter::factory(),'program'=>'aics','status'=>'pending_review'];
    }
}

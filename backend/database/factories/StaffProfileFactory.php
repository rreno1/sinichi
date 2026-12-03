<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class StaffProfileFactory extends Factory {
    public function definition(): array {
        return ['user_id'=>User::factory()->csr(),'phone'=>'00000000000','department'=>'Synthetic training','acknowledged_at'=>now()];
    }
}

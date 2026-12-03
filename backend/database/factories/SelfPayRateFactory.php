<?php
namespace Database\Factories;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
class SelfPayRateFactory extends Factory{
    public function definition():array{return ['amount_centavos'=>30000,'created_by'=>User::factory()->admin()->onboarded()];}
}

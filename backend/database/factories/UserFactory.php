<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => 'patient',
            'account_status'=>'active',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
        ]);
    }

    public function patient(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'patient',
        ]);
    }
    public function csr(): static { return $this->state(['role'=>'csr']); }
    public function doctor(): static { return $this->state(['role'=>'doctor']); }
    public function billing(): static { return $this->state(['role'=>'billing']); }
    public function onboarded(): static {
        return $this->afterCreating(function(User $user){
            if($user->role==='patient') \App\Models\PatientProfile::factory()->create(['user_id'=>$user->id]);
            else \App\Models\StaffProfile::factory()->create(['user_id'=>$user->id,'professional_registration'=>$user->role==='doctor'?'DEMO-LICENSE':null]);
        });
    }
}

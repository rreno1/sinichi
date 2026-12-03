<?php
namespace Database\Factories;
use App\Models\User;
use App\Models\PatientProfile;
use Illuminate\Database\Eloquent\Factories\Factory;
class EncounterFactory extends Factory {
    public function definition(): array { return ['user_id'=>User::factory()->patient()->has(PatientProfile::factory(),'patientProfile'),'service'=>'telehealth','concern'=>'Synthetic training encounter only','status'=>'queued','billing_status'=>'pending']; }
}

<?php

namespace Database\Seeders;

use App\Http\Middleware\RestrictOwnerAcceptance;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DatabaseSeeder extends Seeder
{
    private const EMAIL = 'doctor@agac.test';

    public function run(): void
    {
        $local = app()->environment('local', 'testing') && ! RestrictOwnerAcceptance::requested();
        $privatePilot = RestrictOwnerAcceptance::usesAppSignIn()
            && RestrictOwnerAcceptance::ready()
            && in_array(self::EMAIL, RestrictOwnerAcceptance::recipients(), true);

        if (! $local && ! $privatePilot) {
            throw new RuntimeException('Seed only on a local database or the free private pilot with the exact demo address allowlisted.');
        }

        if (User::query()->where('email', self::EMAIL)->exists()) {
            throw new RuntimeException('The demo doctor address already exists. No record was changed.');
        }

        $password = $this->command?->secret('Demo doctor password');
        if (! is_string($password) || mb_strlen($password) < 15 || strlen($password) > 72 || str_contains($password, "\0")) {
            throw new RuntimeException('Supply a password of at least 15 characters and at most 72 bytes.');
        }

        DB::transaction(function () use ($password): void {
            $doctor = new User(['name' => 'Agac Demo Doctor', 'email' => self::EMAIL, 'password' => $password]);
            $doctor->role = 'doctor';
            $doctor->email_verified_at = now();
            $doctor->save();

            DB::table('doctor_applications')->insert([
                'user_id' => $doctor->id,
                'status' => 'credentials_required',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }
}

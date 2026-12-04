<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class CoveragePreferences
{
    public function enabled(): bool
    {
        return config('pilot.coverage_preferences') && app(ConsultationWorkflow::class)->enabled();
    }

    public function preference(User $patient): ?object
    {
        return DB::table('patient_coverage_preferences')->where('user_id', $patient->id)->first();
    }

    public function needsOnboarding(User $patient): bool
    {
        return $this->enabled() && ! $this->preference($patient);
    }

    public function save(User $patient, bool $interested): void
    {
        abort_unless($this->enabled() && $patient->role === 'patient' && $patient->email_verified_at !== null, 403);
        DB::transaction(function () use ($patient, $interested): void {
            User::whereKey($patient->id)->lockForUpdate()->firstOrFail();
            if ($this->preference($patient)) {
                DB::table('patient_coverage_preferences')->where('user_id', $patient->id)
                    ->update(['interested' => $interested, 'updated_at' => now()]);
            } else {
                DB::table('patient_coverage_preferences')->insert([
                    'user_id' => $patient->id, 'interested' => $interested,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}

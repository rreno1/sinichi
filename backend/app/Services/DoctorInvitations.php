<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DoctorInvitations
{
    public function issue(string $email, ?User $reviewer = null): ?string
    {
        abort_if(config('pilot.synthetic_only'), 404);
        abort_if($reviewer && ($reviewer->role !== 'admin' || $reviewer->email_verified_at === null), 403);
        $email = Str::lower(trim($email));
        if (User::where('email', $email)->exists()) {
            return null;
        }

        $token = Str::random(64);
        DB::table('doctor_invitations')->insert([
            'digest' => hash('sha256', $token),
            'email' => $email,
            'issued_by' => $reviewer?->id,
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);

        return $token;
    }
}

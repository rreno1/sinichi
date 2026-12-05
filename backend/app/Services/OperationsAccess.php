<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class OperationsAccess
{
    public function enabled(): bool
    {
        return config('pilot.doctor_review') && app()->environment('local', 'testing') && ! config('pilot.synthetic_only');
    }

    public function allows(?User $user, string $permission): bool
    {
        if (! $this->enabled() || ! $user || $user->email_verified_at === null
            || ! in_array($permission, ['workspace', 'verification', 'billing'], true)) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role !== 'staff') {
            return false;
        }
        $account = DB::table('staff_accounts')->where('user_id', $user->id)->where('state', 'active')->first();

        return $account && ($permission === 'workspace' ? ($account->verification || $account->billing) : (bool) $account->$permission);
    }
}

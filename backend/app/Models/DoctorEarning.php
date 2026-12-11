<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DoctorEarning extends Model
{
    protected $primaryKey = 'consultation_id';

    public $incrementing = false;

    public $timestamps = false;

    public static function summaryFor(User $doctor): array
    {
        abort_unless(SandboxSettlementReview::enabled() && $doctor->role === 'doctor' && $doctor->email_verified_at !== null, 403);
        $query = self::query()->where('doctor_id', $doctor->id)->where('currency', 'PHP');
        $today = now('Asia/Manila')->startOfDay()->utc();
        $week = now('Asia/Manila')->startOfWeek()->utc();
        $month = now('Asia/Manila')->startOfMonth()->utc();

        return [
            'today' => (clone $query)->where('created_at', '>=', $today)->sum('amount_minor'),
            'week' => (clone $query)->where('created_at', '>=', $week)->sum('amount_minor'),
            'month' => (clone $query)->where('created_at', '>=', $month)->sum('amount_minor'),
            'pending' => (clone $query)->where('state', 'sandbox_pending_settlement')->sum('amount_minor'),
            'reviewed' => (clone $query)->where('state', 'sandbox_reviewed')->sum('amount_minor'),
            'total' => $query->sum('amount_minor'),
        ];
    }
}

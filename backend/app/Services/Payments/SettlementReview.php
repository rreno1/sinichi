<?php

namespace App\Services\Payments;

use App\Models\User;
use App\Services\ConsultationWorkflow;
use App\Services\OperationsAccess;
use Illuminate\Support\Facades\DB;

class SettlementReview
{
    public function enabled(): bool
    {
        return app(ConsultationWorkflow::class)->enabled();
    }

    public function review(User $admin, int $id, string $reference, int $observed): void
    {
        abort_unless($this->enabled() && app(OperationsAccess::class)->allows($admin, 'billing'), 403);
        abort_unless(preg_match('/\A[A-Za-z0-9_.:-]{1,100}\z/', $reference), 422);

        DB::transaction(function () use ($admin, $id, $reference, $observed): void {
            $visit = DB::table('consultations')->where('id', $id)->lockForUpdate()->first();
            $payment = DB::table('consultation_payments')->where('consultation_id', $id)->lockForUpdate()->first();
            $earning = DB::table('doctor_earnings')->where('consultation_id', $id)->lockForUpdate()->first();
            abort_unless($visit && $payment && $earning && $visit->status === 'completed'
                && $visit->payment_status === 'captured' && $payment->state === 'captured'
                && $payment->captured_at && $earning->doctor_id === $visit->doctor_id
                && $earning->currency === 'PHP' && $payment->currency === 'PHP'
                && $observed === (int) $payment->amount_minor && $observed === (int) $visit->amount_minor
                && (int) $earning->amount_minor === (int) $payment->doctor_fee_minor
                && $earning->state === 'sandbox_pending_settlement', 409);
            abort_if(DB::table('sandbox_settlement_reviews')->where('consultation_id', $id)->exists(), 409);
            DB::table('sandbox_settlement_reviews')->insert([
                'consultation_id' => $id, 'reviewer_id' => $admin->id,
                'statement_reference' => $reference, 'observed_minor' => $observed, 'reviewed_at' => now(),
            ]);
            DB::table('doctor_earnings')->where('consultation_id', $id)->update(['state' => 'sandbox_reviewed']);
        }, attempts: 3);
    }

    public function summary(User $doctor): array
    {
        abort_unless($this->enabled() && $doctor->role === 'doctor' && $doctor->email_verified_at !== null, 403);
        $query = DB::table('doctor_earnings')->where('doctor_id', $doctor->id)->where('currency', 'PHP');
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

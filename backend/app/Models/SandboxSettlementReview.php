<?php

namespace App\Models;

use App\Services\ConsultationWorkflow;
use App\Services\OperationsAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SandboxSettlementReview extends Model
{
    protected $primaryKey = 'consultation_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['consultation_id', 'reviewer_id', 'statement_reference', 'observed_minor', 'reviewed_at'];

    protected $hidden = ['statement_reference'];

    public static function enabled(): bool
    {
        return app(ConsultationWorkflow::class)->enabled();
    }

    public static function review(User $admin, int $id, string $reference, int $observed): void
    {
        abort_unless(self::enabled() && app(OperationsAccess::class)->allows($admin, 'billing'), 403);
        abort_unless(preg_match('/\A[A-Za-z0-9_.:-]{1,100}\z/', $reference), 422);

        DB::transaction(function () use ($admin, $id, $reference, $observed): void {
            $visit = DB::table('consultations')->where('id', $id)->lockForUpdate()->first();
            $payment = DB::table('consultation_payments')->where('consultation_id', $id)->lockForUpdate()->first();
            $earning = DoctorEarning::query()->whereKey($id)->lockForUpdate()->first();
            abort_unless($visit && $payment && $earning && $visit->status === 'completed'
                && $visit->payment_status === 'captured' && $payment->state === 'captured'
                && $payment->captured_at && $earning->doctor_id === $visit->doctor_id
                && $earning->currency === 'PHP' && $payment->currency === 'PHP'
                && $observed === (int) $payment->amount_minor && $observed === (int) $visit->amount_minor
                && (int) $earning->amount_minor === (int) $payment->doctor_fee_minor
                && $earning->state === 'sandbox_pending_settlement', 409);
            abort_if(self::query()->whereKey($id)->exists(), 409);
            self::create([
                'consultation_id' => $id, 'reviewer_id' => $admin->id,
                'statement_reference' => $reference, 'observed_minor' => $observed, 'reviewed_at' => now(),
            ]);
            DoctorEarning::query()->whereKey($id)->update(['state' => 'sandbox_reviewed']);
        }, attempts: 3);
    }
}

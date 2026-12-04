<?php

namespace App\Http\Controllers\Patient;

use App\Models\DoctorShift;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\JsonResponse;

final class ScheduledDoctorController
{
    public function __invoke(): JsonResponse
    {
        $now = now();
        $shifts = DoctorShift::query()
            ->with('doctor:id,name')
            ->where('doctor_shifts.ends_at', '>', $now)
            ->where('doctor_shifts.starts_at', '<', $now->copy()->addDays(7))
            ->whereHas('doctor', fn (Builder $doctor) => $doctor
                ->where('role', 'doctor')->where('account_status', 'active')
                ->whereHas('staffProfile')
                ->whereHas('doctorAvailability', fn (Builder $approval) => $approval->whereNotNull('credential_reviewed_at')))
            ->whereNotExists(function (QueryBuilder $earlier) use ($now): void {
                $earlier->selectRaw('1')->from('doctor_shifts as earlier')
                    ->whereColumn('earlier.doctor_id', 'doctor_shifts.doctor_id')
                    ->where('earlier.ends_at', '>', $now)
                    ->where(function (QueryBuilder $before): void {
                        $before->whereColumn('earlier.starts_at', '<', 'doctor_shifts.starts_at')
                            ->orWhere(fn (QueryBuilder $tie) => $tie
                                ->whereColumn('earlier.starts_at', 'doctor_shifts.starts_at')
                                ->whereColumn('earlier.id', '<', 'doctor_shifts.id'));
                    });
            })
            ->orderBy('doctor_shifts.starts_at')->orderBy('doctor_shifts.id')
            ->limit(50)->get(['id', 'doctor_id', 'starts_at', 'ends_at']);

        return response()->json(['doctors' => $shifts->filter(fn (DoctorShift $shift) => $shift->doctor !== null)
            ->map(fn (DoctorShift $shift) => [
                'name' => $shift->doctor->name,
                'starts_at' => $shift->starts_at->toISOString(),
                'ends_at' => $shift->ends_at->toISOString(),
            ])->values()]);
    }
}

<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => DB::table('pending_patient_registrations')->where('expires_at', '<=', now())->delete())
    ->name('remove-expired-patient-registrations')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

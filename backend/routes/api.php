<?php

use App\Http\Controllers\Consultation\WorkflowController;
use App\Http\Middleware\RequireConsultationRehearsal;
use Illuminate\Support\Facades\Route;

// Use the same session, rehearsal gate, and participant authorization as the web route.
Route::prefix('v1')->name('api.v1.')
    ->middleware(['web', RequireConsultationRehearsal::class, 'auth', 'auth.session'])
    ->group(function (): void {
        Route::get('/consultations/{consultation}/status', [WorkflowController::class, 'status'])
            ->whereNumber('consultation')->middleware('throttle:30,1')->name('consultations.status');
    });

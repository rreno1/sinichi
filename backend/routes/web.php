<?php
use Illuminate\Support\Facades\Route;
Route::get('/', fn () => response()->json(['service' => 'Sinichi API']));

// A direct browser PDF navigation need not send an Origin or Referer.
// Start the same web session without relaxing any patient document checks.
Route::get('/api/encounters/{id}/documents/{document}/pdf', [\App\Http\Controllers\Patient\ClinicalDocumentController::class, 'pdf'])
    ->whereNumber(['id', 'document'])
    ->middleware([
        \App\Http\Middleware\PrototypeBoundary::class, \App\Http\Middleware\RequestSize::class,
        'auth:web', 'browser.session', 'throttle:90,1,authenticated', 'active',
        \App\Http\Middleware\EnsureAccountVerified::class,
        'role:patient', 'onboarded', 'identity.prototype', 'identity.verified',
        \App\Http\Middleware\NoStore::class,
    ]);

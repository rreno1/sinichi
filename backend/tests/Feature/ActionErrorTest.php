<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ActionErrorTest extends TestCase
{
    public function test_form_conflict_explains_next_step_without_showing_exception_details(): void
    {
        Route::post('/example-action', static fn () => abort(409, 'internal detail should never appear'))
            ->name('consultations.notes');

        $this->post('/example-action')->assertConflict()
            ->assertSee('The draft may have changed in another tab.')
            ->assertSee('Open consultations')
            ->assertDontSee('internal detail should never appear')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_throttled_form_keeps_retry_after_header(): void
    {
        Route::post('/example-action', static fn () => abort(429, '', ['Retry-After' => '60']));

        $this->post('/example-action')->assertStatus(429)
            ->assertSee('Wait a little before trying again.')
            ->assertHeader('Retry-After', '60');
    }

    public function test_json_action_keeps_its_existing_error_contract(): void
    {
        Route::post('/example-action', static fn () => abort(409, 'Existing client error.'))
            ->name('consultations.notes');

        $this->postJson('/example-action')->assertConflict()
            ->assertJsonPath('message', 'Existing client error.')
            ->assertDontSee('Open consultations');
    }
}

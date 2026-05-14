<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('blocks front desk users from admin routes', function () {
    $user = User::factory()->frontdesk()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/admin/users')
        ->assertStatus(403)
        ->assertJsonPath('message', 'Admin access required.');
});

it('allows admins to access user management routes', function () {
    $admin = User::factory()->admin()->create();

    Sanctum::actingAs($admin);

    $this->getJson('/api/admin/users')
        ->assertOk()
        ->assertJsonStructure([
            'data',
        ]);
});

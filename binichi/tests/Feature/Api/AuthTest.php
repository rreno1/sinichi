<?php

use App\Models\User;

it('logs in a front desk user and returns a bearer token', function () {
    $user = User::factory()->frontdesk()->create([
        'password' => 'password123',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.user.role', 'frontdesk')
        ->assertJsonStructure([
            'message',
            'data' => ['user', 'token', 'token_type'],
        ]);
});

it('logs in an admin user', function () {
    $user = User::factory()->admin()->create([
        'password' => 'password123',
    ]);

    $response = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertOk()
        ->assertJsonPath('data.user.role', 'admin');
});

it('rejects invalid credentials', function () {
    $response = $this->postJson('/api/login', [
        'email' => 'missing@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(422)
        ->assertJsonPath('message', 'The provided credentials are incorrect.');
});

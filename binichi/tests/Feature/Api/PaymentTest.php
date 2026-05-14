<?php

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('updates a manual payment record', function () {
    $user = User::factory()->admin()->create();
    $room = Room::create([
        'name' => 'Standard Queen',
        'code' => 'STD-QUEEN',
        'description' => 'Simple room',
        'price_per_night' => 120,
        'capacity' => 2,
        'total_units' => 2,
        'is_active' => true,
    ]);

    $booking = Booking::create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'guest_name' => 'Paid Guest',
        'guest_email' => 'paid@example.com',
        'check_in_date' => now()->addDay()->toDateString(),
        'check_out_date' => now()->addDays(2)->toDateString(),
        'guests_count' => 1,
        'total_amount' => 120,
        'status' => Booking::STATUS_RESERVED,
    ]);

    $payment = Payment::create([
        'booking_id' => $booking->id,
        'amount' => 120,
        'currency' => 'USD',
        'method' => 'cash',
        'status' => Payment::STATUS_PENDING,
    ]);

    Sanctum::actingAs($user);

    $this->patchJson("/api/payments/{$payment->id}", [
        'status' => Payment::STATUS_PAID,
        'method' => 'cash',
    ])
        ->assertOk()
        ->assertJsonPath('data.status', Payment::STATUS_PAID)
        ->assertJsonPath('data.reference_number', fn ($reference) => is_string($reference) && str_starts_with($reference, 'PAY-'));
});

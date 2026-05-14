<?php

use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

it('creates a booking and a pending payment for staff', function () {
    $user = User::factory()->frontdesk()->create();
    $room = Room::create([
        'name' => 'Standard Queen',
        'code' => 'STD-QUEEN',
        'description' => 'Simple room',
        'price_per_night' => 120,
        'capacity' => 2,
        'total_units' => 2,
        'is_active' => true,
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/bookings', [
        'room_id' => $room->id,
        'check_in_date' => now()->addDay()->toDateString(),
        'check_out_date' => now()->addDays(3)->toDateString(),
        'guests_count' => 2,
        'guest_name' => 'Walk In Guest',
        'guest_email' => 'guest@example.com',
        'payment_method' => 'cash',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.reference_code', fn ($code) => is_string($code) && str_starts_with($code, 'BK-'))
        ->assertJsonPath('data.status', Booking::STATUS_RESERVED)
        ->assertJsonPath('data.payment.status', Payment::STATUS_PENDING)
        ->assertJsonPath('data.payment.method', 'cash');

    $this->assertDatabaseHas('bookings', [
        'user_id' => $user->id,
        'room_id' => $room->id,
        'status' => Booking::STATUS_RESERVED,
    ]);

    $this->assertDatabaseHas('payments', [
        'method' => 'cash',
        'status' => Payment::STATUS_PENDING,
    ]);
});

it('supports check in and check out actions', function () {
    $user = User::factory()->frontdesk()->create();
    $room = Room::create([
        'name' => 'Deluxe Twin',
        'code' => 'DLX-TWIN',
        'description' => 'Simple room',
        'price_per_night' => 180,
        'capacity' => 2,
        'total_units' => 2,
        'is_active' => true,
    ]);

    $booking = Booking::create([
        'user_id' => $user->id,
        'room_id' => $room->id,
        'guest_name' => 'Guest One',
        'guest_email' => 'guest1@example.com',
        'check_in_date' => now()->addDay()->toDateString(),
        'check_out_date' => now()->addDays(2)->toDateString(),
        'guests_count' => 1,
        'total_amount' => 180,
        'status' => Booking::STATUS_RESERVED,
    ]);

    Sanctum::actingAs($user);

    $this->postJson("/api/bookings/{$booking->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.status', Booking::STATUS_CHECKED_IN);

    $this->postJson("/api/bookings/{$booking->id}/check-out")
        ->assertOk()
        ->assertJsonPath('data.status', Booking::STATUS_CHECKED_OUT);
});

it('sends a guest booking confirmation through the external email api when configured', function () {
    $user = User::factory()->frontdesk()->create();
    $room = Room::create([
        'name' => 'Executive Suite',
        'code' => 'EXEC-SUITE',
        'description' => 'A premium room with extra comfort.',
        'price_per_night' => 240,
        'capacity' => 3,
        'total_units' => 1,
        'is_active' => true,
    ]);

    Http::fake([
        'api.resend.com/*' => Http::response(['id' => 'email_123'], 200),
    ]);

    config([
        'services.resend.key' => 'resend-test-key',
        'mail.from.address' => 'bookings@finichi.test',
        'mail.from.name' => 'Hotel Booking',
    ]);

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/bookings', [
        'room_id' => $room->id,
        'check_in_date' => now()->addDay()->toDateString(),
        'check_out_date' => now()->addDays(4)->toDateString(),
        'guests_count' => 2,
        'guest_name' => 'Notification Guest',
        'guest_email' => 'guest@example.com',
        'payment_method' => 'cash',
    ]);

    $response->assertCreated()
        ->assertJsonPath('meta.guest_notification.sent', true)
        ->assertJsonPath('message', 'Booking created successfully. Confirmation email sent to guest@example.com.');

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.resend.com/emails'
            && $request['to'][0] === 'guest@example.com'
            && str_contains($request['subject'], 'Executive Suite');
    });
});

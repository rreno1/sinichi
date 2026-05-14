<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

class BookingController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $bookings = Booking::query()
            ->with(['room', 'payment', 'creator'])
            ->latest()
            ->get();

        return response()->json([
            'data' => $bookings,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'guests_count' => ['required', 'integer', 'min:1'],
            'guest_name' => ['required', 'string', 'max:255'],
            'guest_email' => ['required', 'email', 'max:255'],
            'guest_phone' => ['nullable', 'string', 'max:50'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
            'payment_method' => ['required', Rule::in(['pay_at_hotel', 'cash', 'bank_transfer'])],
        ]);

        $room = Room::query()->where('is_active', true)->findOrFail($data['room_id']);

        if ($data['guests_count'] > $room->capacity) {
            return response()->json([
                'message' => 'Guest count exceeds room capacity.',
            ], 422);
        }

        $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $conflictingBookings = Booking::query()
            ->where('room_id', $room->id)
            ->whereIn('status', [Booking::STATUS_RESERVED, Booking::STATUS_CHECKED_IN])
            ->whereDate('check_in_date', '<', $checkOut)
            ->whereDate('check_out_date', '>', $checkIn)
            ->count();

        if ($conflictingBookings >= $room->total_units) {
            return response()->json([
                'message' => 'No units are available for the selected dates.',
            ], 422);
        }

        $user = $request->user();
        $totalAmount = round(((float) $room->price_per_night) * $nights, 2);
        $guestPhone = filled($data['guest_phone'] ?? null) ? $data['guest_phone'] : null;
        $specialRequests = filled($data['special_requests'] ?? null) ? $data['special_requests'] : null;

        $booking = DB::transaction(function () use ($data, $room, $user, $totalAmount, $guestPhone, $specialRequests) {
            $booking = Booking::create([
                'user_id' => $user->id,
                'room_id' => $room->id,
                'guest_name' => $data['guest_name'],
                'guest_email' => $data['guest_email'],
                'guest_phone' => $guestPhone,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'guests_count' => $data['guests_count'],
                'total_amount' => $totalAmount,
                'status' => Booking::STATUS_RESERVED,
                'special_requests' => $specialRequests,
            ]);

            Payment::create([
                'booking_id' => $booking->id,
                'amount' => $totalAmount,
                'currency' => 'USD',
                'method' => $data['payment_method'],
                'status' => Payment::STATUS_PENDING,
            ]);

            return $booking->load(['room', 'payment', 'creator']);
        });

        $notification = $this->sendGuestConfirmation($booking);
        $message = 'Booking created successfully.';

        if ($notification['sent']) {
            $message .= ' '.$notification['message'];
        } elseif (! $notification['skipped']) {
            $message .= ' '.$notification['message'];
        }

        return response()->json([
            'message' => $message,
            'data' => $booking,
            'meta' => [
                'guest_notification' => $notification,
            ],
        ], 201);
    }

    private function sendGuestConfirmation(Booking $booking): array
    {
        $apiKey = config('services.resend.key');

        if (! $apiKey) {
            return [
                'sent' => false,
                'skipped' => true,
                'provider' => 'resend',
                'message' => 'Guest confirmation email is not configured.',
            ];
        }

        $booking->loadMissing('room');
        $stayLine = sprintf(
            '%s to %s',
            $booking->check_in_date?->format('Y-m-d') ?? '-',
            $booking->check_out_date?->format('Y-m-d') ?? '-'
        );
        $specialRequests = filled($booking->special_requests) ? (string) $booking->special_requests : 'None';
        $subject = sprintf('Booking confirmation for %s', $booking->room?->name ?? 'your stay');
        $text = implode("\n", [
            'Your booking has been confirmed.',
            sprintf('Guest: %s', $booking->guest_name),
            sprintf('Room: %s', $booking->room?->name ?? 'Room'),
            sprintf('Stay: %s', $stayLine),
            sprintf('Guests: %s', $booking->guests_count),
            sprintf('Total: $%s', number_format((float) $booking->total_amount, 2, '.', ',')),
            sprintf('Special requests: %s', $specialRequests),
        ]);
        $html = sprintf(
            '<h1>Booking confirmed</h1><p>Your reservation for <strong>%s</strong> is confirmed.</p><ul><li>Stay: %s</li><li>Guests: %s</li><li>Total: $%s</li><li>Special requests: %s</li></ul>',
            e($booking->room?->name ?? 'your stay'),
            e($stayLine),
            e((string) $booking->guests_count),
            e(number_format((float) $booking->total_amount, 2, '.', ',')),
            e($specialRequests)
        );

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(10)
                ->post('https://api.resend.com/emails', [
                    'from' => sprintf('%s <%s>', config('mail.from.name'), config('mail.from.address')),
                    'to' => [$booking->guest_email],
                    'subject' => $subject,
                    'text' => $text,
                    'html' => $html,
                ]);

            if ($response->successful()) {
                return [
                    'sent' => true,
                    'skipped' => false,
                    'provider' => 'resend',
                    'message' => sprintf('Confirmation email sent to %s.', $booking->guest_email),
                ];
            }

            Log::warning('Booking confirmation email failed.', [
                'booking_id' => $booking->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        } catch (Throwable $throwable) {
            Log::warning('Booking confirmation email threw an exception.', [
                'booking_id' => $booking->id,
                'error' => $throwable->getMessage(),
            ]);
        }

        return [
            'sent' => false,
            'skipped' => false,
            'provider' => 'resend',
            'message' => 'Confirmation email could not be delivered.',
        ];
    }

    public function show(Request $request, Booking $booking): JsonResponse
    {
        return response()->json([
            'data' => $booking->load(['room', 'payment', 'creator']),
        ]);
    }

    public function update(Request $request, Booking $booking): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['reserved', 'checked_in', 'checked_out', 'cancelled'])],
        ]);

        if (array_key_exists('status', $data)) {
            if ($data['status'] === Booking::STATUS_CHECKED_IN) {
                $data['checked_in_at'] = $booking->checked_in_at ?? now();
            }

            if ($data['status'] === Booking::STATUS_CHECKED_OUT) {
                $data['checked_out_at'] = $booking->checked_out_at ?? now();
            }
        }

        $booking->update($data);

        return response()->json([
            'message' => 'Booking updated.',
            'data' => $booking->load(['room', 'payment', 'creator']),
        ]);
    }

    public function checkIn(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status === Booking::STATUS_CANCELLED || $booking->status === Booking::STATUS_CHECKED_OUT) {
            return response()->json([
                'message' => 'Booking cannot be checked in.',
            ], 422);
        }

        $booking->update([
            'status' => Booking::STATUS_CHECKED_IN,
            'checked_in_at' => now(),
        ]);

        return response()->json([
            'message' => 'Guest checked in.',
            'data' => $booking->load(['room', 'payment', 'creator']),
        ]);
    }

    public function checkOut(Request $request, Booking $booking): JsonResponse
    {
        if ($booking->status !== Booking::STATUS_CHECKED_IN) {
            return response()->json([
                'message' => 'Only checked-in guests can be checked out.',
            ], 422);
        }

        $booking->update([
            'status' => Booking::STATUS_CHECKED_OUT,
            'checked_out_at' => now(),
        ]);

        return response()->json([
            'message' => 'Guest checked out.',
            'data' => $booking->load(['room', 'payment', 'creator']),
        ]);
    }

}

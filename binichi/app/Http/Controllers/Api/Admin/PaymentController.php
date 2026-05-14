<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Payment::query()->with(['booking.creator', 'booking.room'])->latest()->paginate(20),
        ]);
    }

    public function update(Request $request, Payment $payment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'method' => ['sometimes', Rule::in(['pay_at_hotel', 'cash', 'bank_transfer'])],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'paid_at' => ['nullable', 'date'],
        ]);

        if (($data['status'] ?? $payment->status) === Payment::STATUS_PAID) {
            $data['paid_at'] = $data['paid_at'] ?? now();
            $data['reference_number'] = $data['reference_number'] ?? $payment->reference_number ?? $this->generateReferenceNumber();
        }

        $payment->update($data);

        return response()->json([
            'message' => 'Payment updated successfully.',
            'data' => $payment->load(['booking.creator', 'booking.room']),
        ]);
    }

    private function generateReferenceNumber(): string
    {
        do {
            $reference = 'PAY-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (Payment::query()->where('reference_number', $reference)->exists());

        return $reference;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Illuminate\Http\JsonResponse;

class RoomController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Room::query()
                ->where('is_active', true)
                ->latest()
                ->get(),
        ]);
    }

    public function show(Room $room): JsonResponse
    {
        abort_if(! $room->is_active, 404);

        return response()->json([
            'data' => $room,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\HoldSeat;
use Illuminate\Http\JsonResponse;

class HoldController extends Controller
{
    public function store(int $seat, HoldSeat $holdSeat): JsonResponse
    {
        $hold = $holdSeat->handle($seat);

        return response()->json([
            'data' => [
                'seat_id' => $hold->seat_id,
                'token' => $hold->token,
                'expires_at' => $hold->expires_at->toIso8601String(),
            ],
        ], 201);
    }
}

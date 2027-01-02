<?php

namespace App\Http\Controllers;

use App\Http\Resources\TripResource;
use App\Models\Seat;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;

class TripSeatController extends Controller
{
    public function index(int $trip): JsonResponse
    {
        $trip = Trip::query()->findOrFail($trip);

        // Loads the holds and the tickets in one query each, instead of one per seat.
        $seats = $trip->seats()->with(['hold', 'ticket'])->orderBy('number')->get();

        return response()->json([
            'data' => [
                'trip' => new TripResource($trip),
                'seats' => $seats->map(fn (Seat $seat) => [
                    'id' => $seat->id,
                    'number' => $seat->number,
                    'status' => $seat->status(),
                ]),
            ],
        ]);
    }
}

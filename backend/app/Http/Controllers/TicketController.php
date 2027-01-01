<?php

namespace App\Http\Controllers;

use App\Actions\BuyTicket;
use App\Http\Requests\BuyTicketRequest;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{
    public function store(BuyTicketRequest $request, BuyTicket $buyTicket): JsonResponse
    {
        $ticket = $buyTicket->handle(
            $request->validated('hold_token'),
            $request->validated('passenger_name'),
            $request->validated('idempotency_key'),
        );

        $seat = $ticket->seat;
        $trip = $seat->trip;

        return response()->json([
            'data' => [
                'code' => $ticket->code,
                'passenger_name' => $ticket->passenger_name,
                'price_cents' => $ticket->price_cents,
                'seat_number' => $seat->number,
                'origin' => $trip->origin,
                'destination' => $trip->destination,
                'departs_at' => $trip->departs_at->toIso8601String(),
            ],
        ], $ticket->wasRecentlyCreated ? 201 : 200);
    }
}

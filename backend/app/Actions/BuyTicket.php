<?php

namespace App\Actions;

use App\Exceptions\HoldNotActiveException;
use App\Exceptions\IdempotencyKeyReusedException;
use App\Exceptions\SeatUnavailableException;
use App\Models\Hold;
use App\Models\Seat;
use App\Models\Ticket;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BuyTicket
{
    private const DEADLOCK_ATTEMPTS = 3;

    /** Returns the existing ticket when the same purchase is sent again. */
    public function handle(string $holdToken, string $passengerName, string $idempotencyKey): Ticket
    {
        try {
            return DB::transaction(
                fn () => $this->buy($holdToken, $passengerName, $idempotencyKey),
                self::DEADLOCK_ATTEMPTS,
            );
        } catch (UniqueConstraintViolationException) {
            // The same key was used at the same time for another seat, which has a different lock.
            throw new IdempotencyKeyReusedException;
        }
    }

    private function buy(string $holdToken, string $passengerName, string $idempotencyKey): Ticket
    {
        $seatId = Hold::query()->where('token', $holdToken)->value('seat_id');

        // Same lock as HoldSeat, so nobody can take the seat during the purchase.
        $seat = $seatId ? Seat::query()->lockForUpdate()->find($seatId) : null;

        // Must come after the lock: a repeated request waits there until the first one has finished.
        $existingTicket = Ticket::query()->where('idempotency_key', $idempotencyKey)->first();

        if ($existingTicket) {
            $isSamePurchase = $existingTicket->passenger_name === $passengerName
                && ($seat === null || $existingTicket->seat_id === $seat->id);

            return $isSamePurchase ? $existingTicket : throw new IdempotencyKeyReusedException;
        }

        // Read again: the hold could have changed while this request was waiting for the lock.
        $hold = $seat?->hold()->where('token', $holdToken)->first();

        if (! $hold?->isActive()) {
            throw new HoldNotActiveException;
        }

        if ($seat->trip->hasDeparted()) {
            throw new SeatUnavailableException;
        }

        $ticket = $seat->ticket()->create([
            'code' => (string) Str::ulid(),
            'idempotency_key' => $idempotencyKey,
            'passenger_name' => $passengerName,
            'price_cents' => $seat->trip->price_cents,
        ]);

        $hold->delete();

        return $ticket;
    }
}

<?php

namespace App\Actions;

use App\Exceptions\SeatUnavailableException;
use App\Models\Hold;
use App\Models\Seat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class HoldSeat
{
    private const DEADLOCK_ATTEMPTS = 3;

    public function handle(int $seatId): Hold
    {
        return DB::transaction(function () use ($seatId) {
            // Buyers of the same seat wait here, one behind another, until the transaction ends.
            // The seat is locked, not the hold, because a free seat has no hold row to lock.
            $seat = Seat::query()->lockForUpdate()->findOrFail($seatId);

            if ($seat->trip->departs_at->isPast() || $seat->ticket()->exists()) {
                throw new SeatUnavailableException;
            }

            $currentHold = $seat->hold()->first();

            if ($currentHold?->isActive()) {
                throw new SeatUnavailableException;
            }

            $currentHold?->delete();

            return $seat->hold()->create([
                'token' => (string) Str::uuid(),
                'expires_at' => now()->addMinutes(config('booking.hold_minutes')),
            ]);
        }, self::DEADLOCK_ATTEMPTS);
    }
}

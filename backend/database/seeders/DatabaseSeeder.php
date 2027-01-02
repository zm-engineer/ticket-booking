<?php

namespace Database\Seeders;

use App\Models\Trip;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const SEATS_PER_TRIP = 40;

    private const ROUTES = [
        ['Madrid', 'Valencia', 240, 2450],
        ['Madrid', 'Zaragoza', 225, 1890],
        ['Valencia', 'Madrid', 240, 2450],
    ];

    /** Creates sample trips for the next three days. */
    public function run(): void
    {
        foreach (self::ROUTES as [$origin, $destination, $minutes, $priceCents]) {
            foreach ([1, 2, 3] as $day) {
                foreach ([8, 16] as $hour) {
                    $departsAt = now(config('booking.timezone'))->addDays($day)->setTime($hour, 0)->utc();

                    $trip = Trip::create([
                        'origin' => $origin,
                        'destination' => $destination,
                        'departs_at' => $departsAt,
                        'arrives_at' => $departsAt->copy()->addMinutes($minutes),
                        'price_cents' => $priceCents,
                    ]);

                    $trip->seats()->createMany(
                        array_map(fn (int $number) => ['number' => $number], range(1, self::SEATS_PER_TRIP)),
                    );
                }
            }
        }
    }
}

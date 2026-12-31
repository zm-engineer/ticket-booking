<?php

namespace Database\Factories;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Trip> */
class TripFactory extends Factory
{
    public function definition(): array
    {
        $departsAt = now()->addDay()->startOfHour();

        return [
            'origin' => 'Madrid',
            'destination' => 'Valencia',
            'departs_at' => $departsAt,
            'arrives_at' => $departsAt->copy()->addHours(4),
            'price_cents' => 2450,
        ];
    }
}

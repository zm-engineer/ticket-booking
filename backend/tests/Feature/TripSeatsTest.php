<?php

namespace Tests\Feature;

use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TripSeatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_seat_has_its_status(): void
    {
        $trip = $this->tripWithSeats(4);
        [, $expired, $held, $sold] = $trip->seats;
        $expired->hold()->create(['token' => 'expired-token', 'expires_at' => now()->subMinute()]);
        $held->hold()->create(['token' => 'secret-token', 'expires_at' => now()->addMinutes(5)]);
        $sold->ticket()->create([
            'code' => (string) Str::ulid(),
            'idempotency_key' => (string) Str::uuid(),
            'passenger_name' => 'Ana Example',
            'price_cents' => 2450,
        ]);

        $response = $this->getJson("/api/trips/{$trip->id}/seats")
            ->assertOk()
            ->assertJsonPath('data.trip.id', $trip->id);

        $this->assertSame(
            [1 => 'available', 2 => 'available', 3 => 'held', 4 => 'sold'],
            array_column($response->json('data.seats'), 'status', 'number'),
        );

        // The hold token is a secret and the passenger name is private.
        $this->assertStringNotContainsString('secret-token', $response->getContent());
        $this->assertStringNotContainsString('Ana Example', $response->getContent());
    }

    public function test_the_number_of_queries_does_not_grow_with_the_seats(): void
    {
        $trip = $this->tripWithSeats(20);
        DB::enableQueryLog();

        $this->getJson("/api/trips/{$trip->id}/seats")->assertOk()->assertJsonCount(20, 'data.seats');

        $this->assertCount(4, DB::getQueryLog());
    }

    public function test_an_unknown_trip_returns_not_found(): void
    {
        $this->getJson('/api/trips/999999/seats')->assertNotFound();
        $this->getJson('/api/trips/abc/seats')->assertNotFound();
    }

    private function tripWithSeats(int $count): Trip
    {
        $trip = Trip::factory()->create();
        $trip->seats()->createMany(array_map(fn (int $number) => ['number' => $number], range(1, $count)));

        return $trip;
    }
}

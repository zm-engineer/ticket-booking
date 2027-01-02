<?php

namespace Tests\Feature;

use App\Models\Seat;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SearchTripsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2027-01-10 10:00', 'Europe/Madrid'));
    }

    public function test_it_returns_only_the_trips_of_that_route_and_day_in_order(): void
    {
        $evening = $this->tripAt('2027-01-15 18:00');
        $morning = $this->tripAt('2027-01-15 08:00');
        $this->tripAt('2027-01-16 08:00');
        $this->tripAt('2027-01-15 08:00', ['destination' => 'Zaragoza']);

        $response = $this->search('2027-01-15')->assertOk();

        $this->assertSame([$morning->id, $evening->id], $response->json('data.*.id'));
    }

    public function test_the_day_starts_and_ends_at_midnight_in_madrid(): void
    {
        $this->tripAt('2027-01-14 23:59');
        $first = $this->tripAt('2027-01-15 00:00');
        $last = $this->tripAt('2027-01-15 23:59');
        $this->tripAt('2027-01-16 00:00');

        $this->assertSame([$first->id, $last->id], $this->search('2027-01-15')->json('data.*.id'));
    }

    public function test_a_trip_that_has_departed_today_is_not_shown(): void
    {
        $this->tripAt('2027-01-10 09:00');
        $later = $this->tripAt('2027-01-10 11:00');

        $this->assertSame([$later->id], $this->search('2027-01-10')->json('data.*.id'));
    }

    public function test_it_counts_free_seats_and_seats_with_an_expired_hold(): void
    {
        $trip = $this->tripAt('2027-01-15 08:00');
        [, $expired, $held, $sold] = $trip->seats()->createMany(
            array_map(fn (int $number) => ['number' => $number], range(1, 4)),
        );
        $this->hold($expired, -1);
        $this->hold($held, 5);
        $sold->ticket()->create([
            'code' => (string) Str::ulid(),
            'idempotency_key' => (string) Str::uuid(),
            'passenger_name' => 'Ana Example',
            'price_cents' => 2450,
        ]);

        $this->search('2027-01-15')->assertJsonPath('data.0.available_seats', 2);
    }

    public function test_the_search_is_validated(): void
    {
        $this->getJson('/api/trips')->assertJsonValidationErrors(['origin', 'destination', 'date']);
        $this->search('2027-01-09')->assertJsonValidationErrors(['date']);
        $this->search('tomorrow')->assertJsonValidationErrors(['date']);
    }

    private function search(string $date): TestResponse
    {
        return $this->getJson("/api/trips?origin=Madrid&destination=Valencia&date={$date}");
    }

    /** @param  array<string, mixed>  $attributes */
    private function tripAt(string $madridTime, array $attributes = []): Trip
    {
        $departsAt = Carbon::parse($madridTime, 'Europe/Madrid')->utc();

        return Trip::factory()->create([
            'departs_at' => $departsAt,
            'arrives_at' => $departsAt->copy()->addHours(4),
            ...$attributes,
        ]);
    }

    private function hold(Seat $seat, int $minutes): void
    {
        $seat->hold()->create(['token' => (string) Str::uuid(), 'expires_at' => now()->addMinutes($minutes)]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Hold;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\Trip;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** These rules live in the database, so they hold even if the application code has a bug. */
class DatabaseRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_trip_cannot_have_the_same_seat_number_twice(): void
    {
        $trip = Trip::factory()->create();
        $trip->seats()->create(['number' => 7]);

        $this->assertUniqueViolation('seats_trip_id_number_unique', fn () => $trip->seats()->create(['number' => 7]));
    }

    public function test_two_trips_can_have_the_same_seat_number(): void
    {
        Seat::factory()->count(2)->create(['number' => 7]);

        $this->assertDatabaseCount('seats', 2);
    }

    public function test_a_seat_cannot_have_two_holds(): void
    {
        $seat = Seat::factory()->create();
        $this->hold($seat);

        $this->assertUniqueViolation('holds_seat_id_unique', fn () => $this->hold($seat));
    }

    public function test_a_seat_cannot_be_sold_twice(): void
    {
        $seat = Seat::factory()->create();
        $this->sell($seat, 'key-1');

        $this->assertUniqueViolation('tickets_seat_id_unique', fn () => $this->sell($seat, 'key-2'));
    }

    public function test_an_idempotency_key_cannot_sell_two_tickets(): void
    {
        [$first, $second] = Seat::factory()->count(2)->create();
        $this->sell($first, 'key-1');

        $this->assertUniqueViolation('tickets_idempotency_key_unique', fn () => $this->sell($second, 'key-1'));
    }

    private function hold(Seat $seat): Hold
    {
        return $seat->hold()->create([
            'token' => (string) Str::uuid(),
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    private function sell(Seat $seat, string $idempotencyKey): Ticket
    {
        return $seat->ticket()->create([
            'code' => (string) Str::ulid(),
            'idempotency_key' => $idempotencyKey,
            'passenger_name' => 'Ana Example',
            'price_cents' => 2450,
        ]);
    }

    /** Checks the index name too, so the test cannot pass because of a different rule. */
    private function assertUniqueViolation(string $index, callable $action): void
    {
        try {
            $action();
        } catch (UniqueConstraintViolationException $exception) {
            $this->assertStringContainsString($index, $exception->getMessage());

            return;
        }

        $this->fail("Expected the unique index {$index} to reject the row.");
    }
}

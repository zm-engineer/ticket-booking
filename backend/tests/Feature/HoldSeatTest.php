<?php

namespace Tests\Feature;

use App\Models\Seat;
use App\Models\Trip;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HoldSeatTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_free_seat_can_be_held_for_the_configured_time(): void
    {
        config(['booking.hold_minutes' => 5]);
        $this->freezeSecond();
        $seat = Seat::factory()->create();

        $response = $this->postJson("/api/seats/{$seat->id}/hold")
            ->assertCreated()
            ->assertJsonPath('data.seat_id', $seat->id)
            ->assertJsonPath('data.expires_at', now()->addMinutes(5)->toIso8601String());

        $this->assertSame($seat->hold->token, $response->json('data.token'));
    }

    public function test_a_held_seat_is_rejected_and_keeps_its_first_hold(): void
    {
        $seat = Seat::factory()->create();
        $token = $this->postJson("/api/seats/{$seat->id}/hold")->json('data.token');

        $this->postJson("/api/seats/{$seat->id}/hold")->assertConflict();

        $this->assertSame($token, $seat->hold()->sole()->token);
    }

    public function test_a_seat_is_free_again_when_its_hold_expires(): void
    {
        $seat = Seat::factory()->create();
        $firstToken = $this->postJson("/api/seats/{$seat->id}/hold")->json('data.token');

        $this->travel(config('booking.hold_minutes'))->minutes();
        $this->travel(1)->seconds();

        $this->postJson("/api/seats/{$seat->id}/hold")->assertCreated();
        $this->assertNotSame($firstToken, $seat->hold()->sole()->token);
    }

    public function test_a_sold_seat_cannot_be_held(): void
    {
        $seat = Seat::factory()->create();
        $seat->ticket()->create([
            'code' => (string) Str::ulid(),
            'idempotency_key' => 'key-1',
            'passenger_name' => 'Ana Example',
            'price_cents' => 2450,
        ]);

        $this->postJson("/api/seats/{$seat->id}/hold")->assertConflict();
        $this->assertDatabaseCount('holds', 0);
    }

    public function test_a_seat_of_a_departed_trip_cannot_be_held(): void
    {
        $trip = Trip::factory()->create(['departs_at' => now()->subHour()]);
        $seat = Seat::factory()->for($trip)->create();

        $this->postJson("/api/seats/{$seat->id}/hold")->assertConflict();
    }

    public function test_an_unknown_seat_returns_not_found(): void
    {
        $this->postJson('/api/seats/999999/hold')->assertNotFound();
        $this->postJson('/api/seats/99999999999999999999/hold')->assertNotFound();
        $this->postJson('/api/seats/abc/hold')->assertNotFound();
    }
}

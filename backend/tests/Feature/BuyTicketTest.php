<?php

namespace Tests\Feature;

use App\Models\Hold;
use App\Models\Seat;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class BuyTicketTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_held_seat_can_be_bought(): void
    {
        $hold = $this->hold();
        $seat = $hold->seat;

        $response = $this->buy($hold->token)
            ->assertCreated()
            ->assertJsonPath('data.passenger_name', 'Ana Example')
            ->assertJsonPath('data.price_cents', $seat->trip->price_cents)
            ->assertJsonPath('data.seat_number', $seat->number);

        $this->assertSame($seat->ticket->code, $response->json('data.code'));
        $this->assertDatabaseCount('holds', 0);
    }

    public function test_the_same_purchase_sent_again_returns_the_same_ticket(): void
    {
        $hold = $this->hold();
        $key = (string) Str::uuid();
        $code = $this->buy($hold->token, $key)->json('data.code');

        $this->buy($hold->token, $key)->assertOk()->assertJsonPath('data.code', $code);

        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_an_expired_hold_cannot_be_bought(): void
    {
        $hold = $this->hold();
        $this->travel(6)->minutes();

        $this->buy($hold->token)->assertConflict();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_an_unknown_token_cannot_buy(): void
    {
        $this->hold();

        $this->buy((string) Str::uuid())->assertConflict();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_trip_that_departed_during_the_hold_cannot_be_bought(): void
    {
        $hold = $this->hold();
        $hold->seat->trip->update(['departs_at' => now()->subMinute()]);

        $this->buy($hold->token)->assertConflict();

        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_a_key_cannot_be_reused_for_another_seat_or_passenger(): void
    {
        $first = $this->hold();
        $second = $this->hold();
        $key = (string) Str::uuid();
        $this->buy($first->token, $key)->assertCreated();

        $this->buy($second->token, $key)->assertUnprocessable();
        $this->buy($first->token, $key, 'Luis Example')->assertUnprocessable();

        $this->assertSame($first->seat_id, Ticket::query()->sole()->seat_id);
    }

    public function test_the_purchase_data_is_validated(): void
    {
        $this->postJson('/api/tickets')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hold_token', 'passenger_name', 'idempotency_key']);
    }

    private function hold(): Hold
    {
        return Seat::factory()->create()->hold()->create([
            'token' => (string) Str::uuid(),
            'expires_at' => now()->addMinutes(5),
        ]);
    }

    private function buy(string $token, ?string $key = null, string $name = 'Ana Example'): TestResponse
    {
        return $this->postJson(
            '/api/tickets',
            ['hold_token' => $token, 'passenger_name' => $name],
            ['Idempotency-Key' => $key ?? (string) Str::uuid()],
        );
    }
}

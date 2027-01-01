<?php

namespace Tests\Feature;

use App\Models\Seat;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Str;
use Tests\Support\SendsSimultaneousRequests;
use Tests\TestCase;

class ConcurrentPurchaseTest extends TestCase
{
    use DatabaseMigrations;
    use SendsSimultaneousRequests;

    private const REQUESTS = 8;

    public function test_the_same_purchase_repeated_at_the_same_time_sells_one_ticket(): void
    {
        $key = (string) Str::uuid();

        $statuses = $this->buyAtTheSameTime(fn () => $key);

        // One request creates the ticket and the others receive that same ticket.
        $this->assertSame([...array_fill(0, self::REQUESTS - 1, '200'), '201'], $statuses);
        $this->assertDatabaseCount('tickets', 1);
    }

    public function test_one_hold_cannot_be_bought_twice_with_different_keys(): void
    {
        $statuses = $this->buyAtTheSameTime(fn () => (string) Str::uuid());

        $this->assertSame(['201', ...array_fill(0, self::REQUESTS - 1, '409')], $statuses);
        $this->assertDatabaseCount('tickets', 1);
    }

    /**
     * @param  callable(): string  $idempotencyKey
     * @return list<string>
     */
    private function buyAtTheSameTime(callable $idempotencyKey): array
    {
        $seat = Seat::factory()->create();
        $hold = $seat->hold()->create(['token' => (string) Str::uuid(), 'expires_at' => now()->addMinutes(5)]);
        $body = json_encode(['hold_token' => $hold->token, 'passenger_name' => 'Ana Example']);

        return $this->sendAtTheSameTime(
            $seat,
            array_map(fn () => ['/api/tickets', $body, $idempotencyKey()], range(1, self::REQUESTS)),
        );
    }
}

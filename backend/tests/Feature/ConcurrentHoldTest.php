<?php

namespace Tests\Feature;

use App\Models\Seat;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\Support\SendsSimultaneousRequests;
use Tests\TestCase;

class ConcurrentHoldTest extends TestCase
{
    use DatabaseMigrations;
    use SendsSimultaneousRequests;

    private const BUYERS = 8;

    public function test_only_one_buyer_gets_a_free_seat(): void
    {
        $seat = Seat::factory()->create();

        $this->assertOnlyOneBuyerGets($seat);
    }

    public function test_only_one_buyer_gets_a_seat_with_an_expired_hold(): void
    {
        $seat = Seat::factory()->create();
        $seat->hold()->create(['token' => 'expired', 'expires_at' => now()->subMinute()]);

        $this->assertOnlyOneBuyerGets($seat);
        $this->assertNotSame('expired', $seat->hold()->sole()->token);
    }

    private function assertOnlyOneBuyerGets(Seat $seat): void
    {
        $statuses = $this->sendAtTheSameTime(
            $seat,
            array_fill(0, self::BUYERS, ["/api/seats/{$seat->id}/hold"]),
        );

        $this->assertSame(['201', ...array_fill(0, self::BUYERS - 1, '409')], $statuses);
        $this->assertDatabaseCount('holds', 1);
    }
}

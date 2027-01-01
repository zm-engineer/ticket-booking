<?php

namespace Tests\Feature;

use App\Models\Seat;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/**
 * Real buyers at the same time: each one is a separate process with its own database connection.
 * RefreshDatabase does not work here, because other connections cannot see its open transaction.
 */
class ConcurrentHoldTest extends TestCase
{
    use DatabaseMigrations;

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
        // The test locks the seat first, so every buyer is waiting before any of them can continue.
        DB::beginTransaction();

        try {
            Seat::query()->lockForUpdate()->findOrFail($seat->id);

            $buyers = array_map(fn () => $this->startBuyer($seat), range(1, self::BUYERS));
            $waiting = $this->waitForBlockedBuyers();
        } finally {
            // Releases the seat: now all the buyers compete for it.
            DB::rollBack();
        }

        $statuses = array_map(fn (InvokedProcess $buyer) => trim($buyer->wait()->output()), $buyers);
        sort($statuses);

        $this->assertSame(self::BUYERS, $waiting, 'All the buyers should wait for the seat lock.');
        $this->assertSame(['201', ...array_fill(0, self::BUYERS - 1, '409')], $statuses);
        $this->assertDatabaseCount('holds', 1);
    }

    private function startBuyer(Seat $seat): InvokedProcess
    {
        return Process::path(base_path())
            ->timeout(30)
            ->start([PHP_BINARY, 'tests/Support/post.php', "/api/seats/{$seat->id}/hold"]);
    }

    private function waitForBlockedBuyers(): int
    {
        $deadline = microtime(true) + 15;

        do {
            Sleep::for(50)->milliseconds();

            $blocked = (int) DB::scalar(
                'select count(*) from sys.dm_exec_requests where blocking_session_id <> 0 and database_id = db_id()',
            );
        } while ($blocked < self::BUYERS && microtime(true) < $deadline);

        return $blocked;
    }
}

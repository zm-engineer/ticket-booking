<?php

namespace Tests\Support;

use App\Models\Seat;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;

/**
 * Real requests at the same time: each one is a separate process with its own database connection.
 * Use it with DatabaseMigrations. RefreshDatabase does not work here, because other connections
 * cannot see its open transaction.
 */
trait SendsSimultaneousRequests
{
    /**
     * @param  list<list<string>>  $requests  Arguments of tests/Support/post.php for each request.
     * @return list<string> Sorted status codes.
     */
    private function sendAtTheSameTime(Seat $seat, array $requests): array
    {
        // The test locks the seat first, so every request is waiting before any of them can continue.
        DB::beginTransaction();

        try {
            Seat::query()->lockForUpdate()->findOrFail($seat->id);

            $processes = array_map(fn (array $arguments) => $this->startRequest($arguments), $requests);
            $waiting = $this->waitForBlockedRequests(count($requests));
        } finally {
            // Releases the seat: now all the requests compete for it.
            DB::rollBack();
        }

        $statuses = array_map(fn (InvokedProcess $process) => trim($process->wait()->output()), $processes);
        sort($statuses);

        $this->assertSame(count($requests), $waiting, 'All the requests should wait for the seat lock.');

        return $statuses;
    }

    /** @param  list<string>  $arguments */
    private function startRequest(array $arguments): InvokedProcess
    {
        return Process::path(base_path())
            ->timeout(30)
            ->start([PHP_BINARY, 'tests/Support/post.php', ...$arguments]);
    }

    private function waitForBlockedRequests(int $expected): int
    {
        $deadline = microtime(true) + 15;

        do {
            Sleep::for(50)->milliseconds();

            $blocked = (int) DB::scalar(
                'select count(*) from sys.dm_exec_requests where blocking_session_id <> 0 and database_id = db_id()',
            );
        } while ($blocked < $expected && microtime(true) < $deadline);

        return $blocked;
    }
}

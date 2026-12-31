<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EnvironmentTest extends TestCase
{
    public function test_the_application_is_running(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_the_tests_use_their_own_sql_server_database(): void
    {
        $this->assertSame('sqlsrv', DB::getDriverName());
        $this->assertSame('ticket_booking_test', DB::scalar('select db_name()'));
    }
}

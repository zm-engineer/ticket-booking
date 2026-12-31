<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            // Last line of defence: the database never accepts two tickets for one seat.
            $table->foreignId('seat_id')->unique()->constrained();
            $table->string('code', 26)->unique();
            // A repeated request with the same key must not sell a second ticket.
            $table->string('idempotency_key', 64)->unique();
            $table->string('passenger_name', 150);
            // Price at the time of sale. The trip price can change later.
            $table->unsignedInteger('price_cents');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};

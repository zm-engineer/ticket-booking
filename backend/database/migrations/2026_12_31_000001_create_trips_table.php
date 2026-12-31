<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->string('origin', 100);
            $table->string('destination', 100);
            $table->dateTime('departs_at');
            $table->dateTime('arrives_at');
            $table->unsignedInteger('price_cents');
            $table->timestamps();

            $table->index(['origin', 'destination', 'departs_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trips');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holds', function (Blueprint $table) {
            $table->id();
            // One hold per seat. An expired hold must be deleted before a new one is created.
            $table->foreignId('seat_id')->unique()->constrained();
            // Secret given to the buyer to prove that the hold is theirs.
            $table->string('token', 36)->unique();
            $table->dateTime('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holds');
    }
};

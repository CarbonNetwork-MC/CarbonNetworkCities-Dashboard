<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which catalog items staff gave, to whom and how many.
     */
    public function up(): void
    {
        Schema::create('given_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // The player who received the items.
            $table->uuid('player_uuid')->nullable();
            // The player who gave them. Empty for the console.
            $table->uuid('given_by_player_uuid')->nullable();
            $table->timestamp('created_at');

            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('given_by_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('given_items');
    }
};

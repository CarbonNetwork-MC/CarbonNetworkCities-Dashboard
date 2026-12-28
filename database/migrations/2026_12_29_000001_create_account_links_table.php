<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds only active links: one user per player and one player per user. Unlinking deletes the row.
     */
    public function up(): void
    {
        Schema::create('account_links', function (Blueprint $table) {
            $table->uuid('player_uuid')->primary();
            $table->uuid('user_uuid')->unique();
            $table->timestamps();

            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('user_uuid')
                ->references('uuid')
                ->on('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_links');
    }
};

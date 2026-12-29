<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds which Cities server uses the inventory of a player. Other servers wait before they load it.
     */
    public function up(): void
    {
        Schema::create('player_inventory_owners', function (Blueprint $table) {
            $table->uuid('player_uuid')->primary();
            $table->string('server_name');
            $table->uuid('session_id')->index();
            // UTC, written with the database clock.
            $table->dateTime('expires_at');

            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_inventory_owners');
    }
};

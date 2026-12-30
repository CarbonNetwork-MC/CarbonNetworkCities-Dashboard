<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds the active profession and the daily bonus of a player. The bonus belongs to the player instead of a
     * profession, so switching professions does not give a second bonus on the same day.
     */
    public function up(): void
    {
        Schema::create('player_profession_states', function (Blueprint $table) {
            $table->uuid('player_uuid')->primary();
            $table->string('active_profession', 32)->nullable();
            // The date and UTC instant of the Cities game clock, not of the real clock.
            $table->date('daily_bonus_date')->nullable();
            $table->dateTime('daily_bonus_started_at', precision: 6)->nullable();
            $table->timestamps();

            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_profession_states');
    }
};

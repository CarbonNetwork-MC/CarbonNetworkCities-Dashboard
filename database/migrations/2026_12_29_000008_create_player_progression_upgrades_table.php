<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds the bought upgrades. The points of a player follow from their experience and are not stored.
     */
    public function up(): void
    {
        Schema::create('player_progression_upgrades', function (Blueprint $table) {
            $table->id();
            $table->uuid('player_uuid');
            $table->string('profession', 32);
            $table->string('upgrade', 64);
            $table->unsignedSmallInteger('rank');
            $table->timestamps();

            $table->unique(['player_uuid', 'profession', 'upgrade'], 'player_progression_upgrades_unique');
            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_progression_upgrades');
    }
};

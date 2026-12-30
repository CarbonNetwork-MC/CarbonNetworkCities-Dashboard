<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds the experience of a player per profession. The level is calculated from the experience by the plugin.
     */
    public function up(): void
    {
        Schema::create('player_progressions', function (Blueprint $table) {
            $table->id();
            $table->uuid('player_uuid');
            $table->string('profession', 32);
            $table->unsignedBigInteger('experience')->default(0);
            $table->timestamps();

            $table->unique(['player_uuid', 'profession']);
            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('player_progressions');
    }
};

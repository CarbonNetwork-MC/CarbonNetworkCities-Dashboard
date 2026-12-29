<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Players who may use a plot. The owner is not a member; see `plots.owner_player_uuid`.
     */
    public function up(): void
    {
        Schema::create('plot_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plot_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->uuid('player_uuid');
            $table->timestamps();

            $table->unique(['plot_id', 'player_uuid']);
            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plot_members');
    }
};

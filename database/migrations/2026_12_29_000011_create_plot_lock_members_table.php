<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Plot members who may open a lock. The foreign keys only accept members of the plot of the lock, and remove
     * them from the lock when they are no longer a member.
     */
    public function up(): void
    {
        Schema::create('plot_lock_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('plot_lock_id');
            $table->unsignedBigInteger('plot_id');
            $table->uuid('player_uuid');
            $table->timestamps();

            $table->unique(['plot_lock_id', 'player_uuid']);
            $table->foreign(['plot_lock_id', 'plot_id'])
                ->references(['id', 'plot_id'])
                ->on('plot_locks')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign(['plot_id', 'player_uuid'])
                ->references(['plot_id', 'player_uuid'])
                ->on('plot_members')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plot_lock_members');
    }
};

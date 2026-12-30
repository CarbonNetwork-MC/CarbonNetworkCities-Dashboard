<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds the use of every mine and the speed of every level per hour in UTC. Nothing is stored per player. Mines are
     * kept by name, so their numbers stay when a mine is deleted.
     */
    public function up(): void
    {
        Schema::create('mine_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('mine_name', 64);
            $table->dateTime('hour')->index();
            $table->unsignedInteger('player_seconds')->default(0);
            $table->unsignedSmallInteger('peak_players')->default(0);
            $table->unsignedInteger('blocks')->default(0);
            $table->unsignedInteger('ores')->default(0);
            $table->unsignedInteger('checked_blocks')->default(0);
            $table->unsignedInteger('empty_blocks')->default(0);
            $table->timestamps();

            $table->unique(['mine_name', 'hour']);
        });

        Schema::create('mine_item_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('mine_name', 64);
            $table->dateTime('hour')->index();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount');
            $table->timestamps();

            $table->unique(['mine_name', 'hour', 'item_id']);
        });

        Schema::create('progression_statistics', function (Blueprint $table) {
            $table->id();
            $table->string('profession', 32);
            $table->unsignedSmallInteger('level');
            $table->dateTime('hour')->index();
            $table->unsignedInteger('player_seconds')->default(0);
            $table->unsignedInteger('blocks')->default(0);
            $table->decimal('experience', 14, 2)->unsigned()->default(0);
            $table->timestamps();

            $table->unique(['profession', 'level', 'hour']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progression_statistics');
        Schema::dropIfExists('mine_item_statistics');
        Schema::dropIfExists('mine_statistics');
    }
};

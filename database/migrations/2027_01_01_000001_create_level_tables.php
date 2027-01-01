<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The Cities level of a player, which comes from goals that each give EXP once.
     */
    public function up(): void
    {
        Schema::create('level_goals', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            // What the player needs, such as the number of mined blocks.
            $table->unsignedBigInteger('target');
            $table->unsignedSmallInteger('experience');
            $table->timestamps();

            $table->unique(['type', 'target']);
        });

        Schema::create('player_level_goals', function (Blueprint $table) {
            $table->id();
            $table->uuid('player_uuid');
            // The type and target of the goal, so a reached goal stays when staff remove it from level_goals.
            $table->string('goal', 100);
            // What the player got, so a later change of the goal does not take levels away.
            $table->integer('experience');
            $table->timestamps();

            $table->unique(['player_uuid', 'goal']);
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('player_counters', function (Blueprint $table) {
            $table->id();
            $table->uuid('player_uuid');
            $table->string('counter', 32);
            $table->unsignedBigInteger('value')->default(0);
            $table->timestamps();

            $table->unique(['player_uuid', 'counter']);
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->cascadeOnDelete();
        });

        // The level had no meaning before. Cities stores the real one as soon as a player joins.
        Schema::table('players', function (Blueprint $table) {
            $table->integer('level')->default(0)->change();
        });
        DB::table('players')->update(['level' => 0]);
    }

    public function down(): void
    {
        Schema::table('players', function (Blueprint $table) {
            $table->integer('level')->default(1)->change();
        });
        Schema::dropIfExists('player_counters');
        Schema::dropIfExists('player_level_goals');
        Schema::dropIfExists('level_goals');
    }
};

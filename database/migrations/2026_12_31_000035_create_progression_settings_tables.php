<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The rules of professions and mines. Cities had them in progression.yml before.
     */
    public function up(): void
    {
        Schema::create('progression_settings', function (Blueprint $table) {
            // There is one row, with ID 1.
            $table->unsignedTinyInteger('id')->primary();
            $table->json('available_professions');
            $table->unsignedSmallInteger('maximum_level');
            // Going from a level to the next one costs this number times the level squared.
            $table->unsignedInteger('experience_factor');
            $table->unsignedSmallInteger('daily_bonus_minutes');
            $table->decimal('daily_bonus_multiplier', 5, 2);
            $table->unsignedSmallInteger('points_per_level');
            $table->unsignedSmallInteger('double_points_from_level');
            // In whole euros.
            $table->unsignedInteger('switch_price_base');
            $table->unsignedInteger('switch_price_per_level');
            $table->unsignedInteger('reset_price_per_point');
            $table->unsignedInteger('ore_respawn_seconds');
            $table->string('depleted_block', 100);
            $table->unsignedSmallInteger('mine_reset_minutes');
            $table->timestamps();
        });

        Schema::create('progression_upgrades', function (Blueprint $table) {
            $table->id();
            $table->string('upgrade', 64)->unique();
            $table->unsignedSmallInteger('required_level');
            // The points for each rank. The number of costs is the highest rank.
            $table->json('costs');
            $table->decimal('effect_per_rank', 5, 2);
            $table->timestamps();
        });

        Schema::create('level_prefixes', function (Blueprint $table) {
            $table->id();
            $table->string('profession', 32);
            $table->unsignedSmallInteger('level');
            $table->string('prefix', 32);
            $table->timestamps();

            $table->unique(['profession', 'prefix']);
        });

        Schema::create('gem_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gem_items');
        Schema::dropIfExists('level_prefixes');
        Schema::dropIfExists('progression_upgrades');
        Schema::dropIfExists('progression_settings');
    }
};

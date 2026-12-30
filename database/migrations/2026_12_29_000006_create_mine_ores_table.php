<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds the blocks that can be mined and their rewards. The settings apply to every mine.
     */
    public function up(): void
    {
        Schema::create('mine_ores', function (Blueprint $table) {
            $table->id();
            $table->string('block_material', 100)->unique();
            $table->foreignId('item_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('experience');
            $table->unsignedSmallInteger('required_level')->default(1);
            $table->unsignedInteger('respawn_seconds');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mine_ores');
    }
};

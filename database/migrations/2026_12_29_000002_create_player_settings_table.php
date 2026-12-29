<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One row per player and one column per setting. A player without a row uses the column defaults.
     */
    public function up(): void
    {
        Schema::create('player_settings', function (Blueprint $table) {
            $table->uuid('player_uuid')->primary();
            $table->boolean('show_staff_tag')->default(true);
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
        Schema::dropIfExists('player_settings');
    }
};

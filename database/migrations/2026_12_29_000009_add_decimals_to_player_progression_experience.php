<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the decimals of a bonus on a block that gives little experience, such as 1.5 for stone.
     */
    public function up(): void
    {
        Schema::table('player_progressions', function (Blueprint $table) {
            $table->decimal('experience', 14, 2)->unsigned()->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('player_progressions', function (Blueprint $table) {
            $table->unsignedBigInteger('experience')->default(0)->change();
        });
    }
};

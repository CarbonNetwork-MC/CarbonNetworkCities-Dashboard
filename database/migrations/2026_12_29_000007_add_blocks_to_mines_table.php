<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Mined blocks come back as a random block of the mine, written like a WorldEdit pattern.
     * The respawn time is the same for every block and is set in the Cities configuration.
     */
    public function up(): void
    {
        Schema::table('mines', function (Blueprint $table) {
            $table->string('blocks', 1000)->default('100%stone')->after('max_z');
        });
        Schema::table('mine_ores', function (Blueprint $table) {
            $table->dropColumn('respawn_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('mine_ores', function (Blueprint $table) {
            $table->unsignedInteger('respawn_seconds')->default(60);
        });
        Schema::table('mines', function (Blueprint $table) {
            $table->dropColumn('blocks');
        });
    }
};

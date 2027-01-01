<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regions and hidden signs that give EXP for the Cities level when a player finds them.
     */
    public function up(): void
    {
        Schema::table('regions', function (Blueprint $table) {
            // Off for a region that players do not have to find, such as one that only staff can enter.
            $table->boolean('is_discoverable')->default(true)->after('city_id');
        });

        Schema::create('secret_signs', function (Blueprint $table) {
            $table->id();
            $table->string('world', 100);
            $table->integer('x');
            $table->integer('y');
            $table->integer('z');
            $table->timestamps();

            $table->unique(['world', 'x', 'y', 'z']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_signs');
        Schema::table('regions', function (Blueprint $table) {
            $table->dropColumn('is_discoverable');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A box of blocks. Both corners belong to the region.
     * Regions in the same world never overlap. Take the database lock `cities_regions` before checking this
     * and adding a region, as Cities does.
     */
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('display_name', 50);
            $table->foreignId('city_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('world', 100);
            $table->integer('min_x');
            $table->integer('min_y');
            $table->integer('min_z');
            $table->integer('max_x');
            $table->integer('max_y');
            $table->integer('max_z');
            $table->timestamps();

            $table->index(['world', 'min_x', 'max_x']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('regions');
    }
};

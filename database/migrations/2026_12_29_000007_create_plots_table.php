<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A box of blocks inside one region. Both corners belong to the plot.
     * Plots in the same world never overlap. Take the database lock `cities_regions` before checking this
     * and adding a plot, as Cities does.
     */
    public function up(): void
    {
        Schema::create('plots', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 50);
            $table->enum('type', ['house', 'store', 'farm', 'factory', 'office', 'other']);
            $table->foreignId('region_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('owner_player_uuid')->nullable();
            $table->string('world', 100);
            $table->integer('min_x');
            $table->integer('min_y');
            $table->integer('min_z');
            $table->integer('max_x');
            $table->integer('max_y');
            $table->integer('max_z');
            // All five are filled in, or none of them.
            $table->double('teleport_x')->nullable();
            $table->double('teleport_y')->nullable();
            $table->double('teleport_z')->nullable();
            $table->float('teleport_yaw')->nullable();
            $table->float('teleport_pitch')->nullable();
            $table->timestamps();

            $table->index(['world', 'min_x', 'max_x']);
            $table->foreign('owner_player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plots');
    }
};

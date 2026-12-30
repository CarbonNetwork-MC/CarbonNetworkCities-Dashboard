<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Destinations with a timetable, the areas where players wait for the departure, and the NPCs with the tickets.
     */
    public function up(): void
    {
        Schema::create('transport_destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('display_name', 50);
            $table->foreignId('teleport_point_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // The name of a Minecraft color, or #rrggbb.
            $table->string('color', 20);
            $table->string('icon_material', 100);
            $table->unsignedSmallInteger('interval_minutes');
            // Minutes after midnight, less than the interval.
            $table->unsignedSmallInteger('first_minute');
            $table->timestamps();
        });

        Schema::create('boarding_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transport_destination_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('world', 100);
            $table->integer('min_x');
            $table->integer('min_y');
            $table->integer('min_z');
            $table->integer('max_x');
            $table->integer('max_y');
            $table->integer('max_z');
            $table->timestamps();
        });

        Schema::create('ticket_npcs', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 50);
            $table->string('world', 100);
            $table->double('x');
            $table->double('y');
            $table->double('z');
            $table->float('yaw');
            $table->text('skin_value')->nullable();
            $table->text('skin_signature')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_npcs');
        Schema::dropIfExists('boarding_areas');
        Schema::dropIfExists('transport_destinations');
    }
};

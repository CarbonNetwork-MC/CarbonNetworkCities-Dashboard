<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Places where players can arrive, and the pressure plates that take them there.
     */
    public function up(): void
    {
        Schema::create('teleport_points', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            // The name of the server in Velocity.
            $table->string('server_name', 100);
            $table->string('world', 100);
            $table->double('x');
            $table->double('y');
            $table->double('z');
            $table->float('yaw');
            $table->float('pitch');
            $table->timestamps();
        });

        Schema::create('teleporters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teleport_point_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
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
        Schema::dropIfExists('teleporters');
        Schema::dropIfExists('teleport_points');
    }
};

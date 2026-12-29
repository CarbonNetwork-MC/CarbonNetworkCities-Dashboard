<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A locked block inside a plot, such as a door or chest. A door or double chest has one lock for both blocks.
     */
    public function up(): void
    {
        Schema::create('plot_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plot_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('world', 100);
            $table->integer('x');
            $table->integer('y');
            $table->integer('z');
            $table->timestamps();

            $table->unique(['world', 'x', 'y', 'z']);
            // Lets `plot_lock_members` refer to the lock together with its plot.
            $table->unique(['id', 'plot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plot_locks');
    }
};

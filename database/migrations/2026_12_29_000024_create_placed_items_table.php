<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catalog items that players placed in the world. An item without a plot stands on the street.
     */
    public function up(): void
    {
        Schema::create('placed_items', function (Blueprint $table) {
            $table->uuid('uuid')->primary();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // The exact item, which the player gets back.
            $table->longText('item_data');
            $table->string('world', 100);
            $table->integer('x');
            // Not a whole number on a slab.
            $table->double('y');
            $table->integer('z');
            $table->float('yaw');
            // The size of the area to click, from the catalog at that moment.
            $table->unsignedTinyInteger('width');
            $table->double('height');
            $table->foreignId('plot_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('placed_by_player_uuid')->nullable();
            $table->timestamp('created_at');

            $table->index(['world', 'x', 'z']);
            $table->foreign('placed_by_player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('placed_items');
    }
};

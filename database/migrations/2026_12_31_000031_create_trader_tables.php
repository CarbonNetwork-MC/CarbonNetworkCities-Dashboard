<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The NPCs that buy resources from players, what they pay, and everything players sold to them.
     */
    public function up(): void
    {
        Schema::create('trader_npcs', function (Blueprint $table) {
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

        Schema::create('resource_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->unique()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            // For one item.
            $table->unsignedInteger('price_cents');
            $table->timestamps();
        });

        Schema::create('resource_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('player_uuid')->nullable();
            $table->unsignedInteger('quantity');
            // For one item, at the moment of the sale.
            $table->unsignedInteger('price_cents');
            $table->timestamp('created_at');

            $table->index('created_at');
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_sales');
        Schema::dropIfExists('resource_prices');
        Schema::dropIfExists('trader_npcs');
    }
};

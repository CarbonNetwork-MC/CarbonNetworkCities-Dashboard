<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A block in a plot of a company where players pay with their card. The money goes to the company account.
     */
    public function up(): void
    {
        Schema::create('pin_consoles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plot_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('company_bank_account_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('world', 100);
            $table->integer('x');
            $table->integer('y');
            $table->integer('z');
            $table->boolean('is_active')->default(true);
            // The bank employee who placed it. Empty when that player was removed.
            $table->uuid('placed_by_player_uuid')->nullable();
            $table->timestamps();

            $table->unique(['world', 'x', 'y', 'z']);
            $table->foreign('placed_by_player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pin_consoles');
    }
};

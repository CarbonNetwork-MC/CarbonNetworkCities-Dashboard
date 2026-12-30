<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who registered, changed or closed a company, and who hired or fired whom. Rows are only added.
     */
    public function up(): void
    {
        Schema::create('company_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('action', ['registered', 'owner_changed', 'hired', 'fired', 'role_changed', 'closed']);
            // The player the action is about, such as the new employee.
            $table->uuid('player_uuid')->nullable();
            $table->enum('role', ['employee', 'manager'])->nullable();
            // The player who did it. Empty for the console.
            $table->uuid('actor_player_uuid')->nullable();
            $table->timestamp('created_at');

            $table->index(['company_id', 'created_at']);
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('actor_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_history');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Holds at most one code per player. Cities replaces the row for a new code and the Dashboard deletes a used code.
     */
    public function up(): void
    {
        Schema::create('account_link_codes', function (Blueprint $table) {
            $table->uuid('player_uuid')->primary();
            $table->char('code_hash', 64)->unique(); // SHA-256 of the code without dashes, in upper case
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->foreign('player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_link_codes');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which cards the bank issued, to whom and by whom. A card is for a personal account or for a company.
     */
    public function up(): void
    {
        Schema::create('bank_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personal_bank_account_id')->nullable()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // The player who received the card.
            $table->uuid('player_uuid')->nullable();
            // The player who issued it. Empty for the console.
            $table->uuid('issued_by_player_uuid')->nullable();
            $table->timestamp('created_at');

            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('issued_by_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_cards');
    }
};

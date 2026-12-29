<?php

use App\Enums\BankTransactionType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The history of company accounts, like `bank_transactions` for personal accounts. Rows are only added.
     */
    public function up(): void
    {
        Schema::create('company_bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_bank_account_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('type', array_column(BankTransactionType::cases(), 'value'));
            $table->decimal('amount', 19, 2)->unsigned();
            $table->decimal('balance_after', 19, 2)->unsigned();
            $table->string('idempotency_key', 191);
            // The player who used the account, because several people can.
            $table->uuid('player_uuid')->nullable();
            $table->string('description')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();

            $table->unique(
                ['company_bank_account_id', 'idempotency_key'],
                'company_bank_transactions_account_idempotency_unique'
            );
            $table->index(['company_bank_account_id', 'created_at'], 'company_bank_transactions_account_created_index');
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_bank_transactions');
    }
};

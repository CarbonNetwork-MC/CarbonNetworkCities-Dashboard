<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = ['opening_balance', 'deposit', 'withdrawal', 'transfer_in', 'transfer_out', 'payment', 'refund'];

    /**
     * `payment` is money that leaves an account. The account that receives it needs a type of its own.
     */
    public function up(): void
    {
        $this->setTypes([...self::TYPES, 'payment_received']);
    }

    public function down(): void
    {
        $this->setTypes(self::TYPES);
    }

    /** @param list<string> $types */
    private function setTypes(array $types): void
    {
        foreach (['bank_transactions', 'company_bank_transactions'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($types) {
                $table->enum('type', $types)->change();
            });
        }
    }
};

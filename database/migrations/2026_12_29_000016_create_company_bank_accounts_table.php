<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every company has an account named `Main`. Companies that are already open get theirs here.
     */
    public function up(): void
    {
        Schema::create('company_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 30);
            $table->char('currency', 3);
            $table->decimal('balance', 19, 2)->unsigned()->default(0);
            // The player who opened it. Empty for the main account and for the console.
            $table->uuid('opened_by_player_uuid')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->foreign('opened_by_player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });

        DB::table('company_bank_accounts')->insertUsing(
            ['company_id', 'name', 'currency', 'created_at', 'updated_at'],
            DB::table('companies')
                ->whereNull('closed_at')
                ->selectRaw("id, 'Main', 'EUR', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP")
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('company_bank_accounts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Players can have several accounts of the same type, so an account can have a name to tell them apart.
     */
    public function up(): void
    {
        Schema::table('personal_bank_accounts', function (Blueprint $table) {
            $table->string('name', 30)->nullable()->after('type');
            // The player who opened it. Empty for the account from the onboarding and for the console.
            $table->uuid('opened_by_player_uuid')->nullable()->after('balance');

            // Accounts without a name do not conflict with each other.
            $table->unique(['player_uuid', 'name']);
            $table->foreign('opened_by_player_uuid')
                ->references('uuid')
                ->on('players')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('personal_bank_accounts', function (Blueprint $table) {
            $table->dropForeign(['opened_by_player_uuid']);
            $table->dropUnique(['player_uuid', 'name']);
            $table->dropColumn(['name', 'opened_by_player_uuid']);
        });
    }
};

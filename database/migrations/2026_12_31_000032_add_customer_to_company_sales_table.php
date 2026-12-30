<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The player who buys. Sales from before this column have no customer. */
    public function up(): void
    {
        Schema::table('company_sales', function (Blueprint $table) {
            $table->uuid('customer_player_uuid')->nullable()->after('seller_player_uuid');
            $table->foreign('customer_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('company_sales', function (Blueprint $table) {
            $table->dropForeign(['customer_player_uuid']);
            $table->dropColumn('customer_player_uuid');
        });
    }
};

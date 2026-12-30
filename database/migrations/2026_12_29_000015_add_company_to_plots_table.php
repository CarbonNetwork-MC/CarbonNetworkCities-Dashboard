<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A plot belongs to a player or a company, never to both. Always write both columns together.
     */
    public function up(): void
    {
        Schema::table('plots', function (Blueprint $table) {
            $table->foreignId('owner_company_id')
                ->nullable()
                ->after('owner_player_uuid')
                ->constrained('companies')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('plots', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_company_id');
        });
    }
};

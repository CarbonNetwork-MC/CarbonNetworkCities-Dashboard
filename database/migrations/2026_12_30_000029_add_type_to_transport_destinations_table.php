<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing destinations become trains, because their default icon is a minecart.
     */
    public function up(): void
    {
        Schema::table('transport_destinations', function (Blueprint $table) {
            $table->enum('type', ['bus', 'train', 'metro', 'tram', 'plane', 'boat'])
                ->default('train')
                ->after('display_name');
        });
    }

    public function down(): void
    {
        Schema::table('transport_destinations', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};

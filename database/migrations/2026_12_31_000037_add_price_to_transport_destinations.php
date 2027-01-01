<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A ticket of 0 cents is free.
        Schema::table('transport_destinations', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->default(0)->after('first_minute');
        });
    }

    public function down(): void
    {
        Schema::table('transport_destinations', fn (Blueprint $table) => $table->dropColumn('price_cents'));
    }
};

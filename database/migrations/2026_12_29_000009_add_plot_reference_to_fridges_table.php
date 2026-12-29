<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A plot with fridges cannot be deleted, because the stored items would lose their owner.
     */
    public function up(): void
    {
        Schema::table('fridges', function (Blueprint $table) {
            $table->foreign('owner_plot_id')->references('id')->on('plots')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('fridges', function (Blueprint $table) {
            $table->dropForeign(['owner_plot_id']);
        });
    }
};

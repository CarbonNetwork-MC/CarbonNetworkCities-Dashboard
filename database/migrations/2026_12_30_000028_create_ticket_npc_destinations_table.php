<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The destinations that staff chose for a ticket NPC. An NPC without rows offers every destination.
     */
    public function up(): void
    {
        Schema::create('ticket_npc_destinations', function (Blueprint $table) {
            $table->foreignId('ticket_npc_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('transport_destination_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['ticket_npc_id', 'transport_destination_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_npc_destinations');
    }
};

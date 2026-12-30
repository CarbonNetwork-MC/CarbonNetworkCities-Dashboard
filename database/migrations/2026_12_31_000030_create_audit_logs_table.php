<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who changed what in the game or on the Dashboard. Rows are only added, never changed.
     */
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('source', ['game', 'dashboard']);
            // Who did it. Both are empty for the console.
            $table->uuid('actor_player_uuid')->nullable();
            $table->uuid('actor_user_uuid')->nullable();
            // For example plot.owner_set.
            $table->string('action', 100);
            // What it was about. This is a name instead of a foreign key, so it stays after the subject is removed.
            $table->string('subject_type', 50);
            $table->string('subject', 191);
            // The player it was about, if any.
            $table->uuid('player_uuid')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->timestamp('created_at');

            $table->index(['subject_type', 'subject']);
            $table->index('action');
            $table->index('created_at');
            $table->foreign('actor_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('actor_user_uuid')->references('uuid')->on('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};

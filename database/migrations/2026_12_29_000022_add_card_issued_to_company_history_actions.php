<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const ACTIONS = ['registered', 'owner_changed', 'hired', 'fired', 'role_changed', 'closed'];

    /**
     * Records who gave a KvK card to whom.
     */
    public function up(): void
    {
        $this->setActions([...self::ACTIONS, 'card_issued']);
    }

    public function down(): void
    {
        $this->setActions(self::ACTIONS);
    }

    /** @param list<string> $actions */
    private function setActions(array $actions): void
    {
        Schema::table('company_history', function (Blueprint $table) use ($actions) {
            $table->enum('action', $actions)->change();
        });
    }
};

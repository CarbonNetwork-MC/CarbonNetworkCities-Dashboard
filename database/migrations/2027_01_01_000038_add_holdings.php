<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const FUNCTIONS = ['regular', 'wholesale', 'municipality', 'bank', 'coc'];

    private const ACTIONS = ['registered', 'owner_changed', 'hired', 'fired', 'role_changed', 'closed', 'card_issued'];

    /**
     * Lets an owner combine companies in a holding, which is a company of its own type.
     */
    public function up(): void
    {
        $this->setFunctions([...self::FUNCTIONS, 'holding']);
        $this->setActions([...self::ACTIONS, 'holding_joined', 'holding_left']);
        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('holding_company_id')->nullable()->after('owner_player_uuid')
                ->constrained('companies')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropConstrainedForeignId('holding_company_id'));
        DB::table('company_history')->whereIn('action', ['holding_joined', 'holding_left'])->delete();
        $this->setActions(self::ACTIONS);
        DB::table('company_types')->where('function', 'holding')->update(['function' => 'regular']);
        $this->setFunctions(self::FUNCTIONS);
    }

    /** @param list<string> $functions */
    private function setFunctions(array $functions): void
    {
        Schema::table('company_types', function (Blueprint $table) use ($functions) {
            $table->enum('function', $functions)->default('regular')->change();
        });
    }

    /** @param list<string> $actions */
    private function setActions(array $actions): void
    {
        Schema::table('company_history', function (Blueprint $table) use ($actions) {
            $table->enum('action', $actions)->change();
        });
    }
};

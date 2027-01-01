<?php

use App\Enums\ApplicationStatus;
use App\Enums\CompanyFunction;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The types of companies, and applications of players for a company. Cities reads the types when staff register a
     * company in the game.
     */
    public function up(): void
    {
        Schema::create('company_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('name', 50);
            $table->enum('function', array_column(CompanyFunction::cases(), 'value'))->default(CompanyFunction::Regular->value);
            $table->decimal('fee', 10, 2)->unsigned()->default(0);
            $table->boolean('is_requestable')->default(false);
            // Otherwise the company only sells items from the categories of its type.
            $table->boolean('sells_everything')->default(false);
            // A list of values from PlotType.
            $table->json('plot_types');
            $table->timestamps();
        });

        Schema::create('company_type_item_category', function (Blueprint $table) {
            $table->foreignId('company_type_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('item_category_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();

            $table->primary(['company_type_id', 'item_category_id']);
        });

        // Companies from before this migration can have no type, and no country when their plots do not tell it.
        Schema::table('companies', function (Blueprint $table) {
            $table->foreignId('company_type_id')->nullable()->after('owner_player_uuid')->constrained()
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('country_id')->nullable()->after('company_type_id')->constrained()
                ->cascadeOnUpdate()->restrictOnDelete();
        });
        $this->moveWholesalers();
        $this->fillCountries();
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('is_wholesaler'));

        Schema::create('company_applications', function (Blueprint $table) {
            $table->id();
            $table->uuid('player_uuid');
            $table->foreignId('company_type_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('plot_id')->nullable()->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->string('name', 50);
            $table->string('motivation', 500);
            // A copy, so the player pays what the page showed when they applied.
            $table->decimal('fee', 10, 2)->unsigned();
            $table->enum('status', array_column(ApplicationStatus::cases(), 'value'))->default(ApplicationStatus::Pending->value)->index();
            $table->string('reason', 500)->nullable();
            $table->uuid('reviewed_by_user_uuid')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('company_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamps();

            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreign('reviewed_by_user_uuid')->references('uuid')->on('users')->cascadeOnUpdate()->nullOnDelete();
        });

        // The type of a company replaces this permission.
        DB::table(config('permission.table_names.permissions'))->where('name', 'companies.wholesale')->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('company_applications');
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_wholesaler')->default(false)->after('owner_player_uuid');
        });
        DB::table('companies')->whereIn(
            'company_type_id', DB::table('company_types')->where('function', CompanyFunction::Wholesale->value)->select('id'),
        )->update(['is_wholesaler' => true]);
        Schema::table('companies', function (Blueprint $table) {
            $table->dropConstrainedForeignId('country_id');
            $table->dropConstrainedForeignId('company_type_id');
        });
        Schema::dropIfExists('company_type_item_category');
        Schema::dropIfExists('company_types');
    }

    /** CompanyTypesSeeder adds the same type and keeps this row. */
    private function moveWholesalers(): void
    {
        if (DB::table('companies')->where('is_wholesaler', true)->doesntExist()) {
            return;
        }
        $typeId = DB::table('company_types')->insertGetId([
            'code' => 'WHOLESALE', 'name' => 'Wholesaler', 'function' => CompanyFunction::Wholesale->value,
            'sells_everything' => true, 'plot_types' => json_encode(['store', 'factory', 'other']),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('companies')->where('is_wholesaler', true)->update(['company_type_id' => $typeId]);
    }

    /** Only when all plots of the company are in one country. */
    private function fillCountries(): void
    {
        DB::table('plots')->join('regions', 'regions.id', '=', 'plots.region_id')->join('cities', 'cities.id', '=', 'regions.city_id')
            ->whereNotNull('plots.owner_company_id')->groupBy('plots.owner_company_id')
            ->havingRaw('COUNT(DISTINCT cities.country_id) = 1')
            ->selectRaw('plots.owner_company_id AS company_id, MIN(cities.country_id) AS country_id')->get()
            ->each(fn (object $row) => DB::table('companies')->where('id', $row->company_id)->update(['country_id' => $row->country_id]));
    }
};

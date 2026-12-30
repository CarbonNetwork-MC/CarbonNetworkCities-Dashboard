<?php

use App\Enums\EarningKind;
use App\Enums\TipScheme;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Salaries and tips. The Dashboard fills these tables, and Cities reads them before it closes a company. */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('salary_percentage', 5, 2)->unsigned()->default(15)->after('owner_player_uuid');
            $table->enum('tip_scheme', array_column(TipScheme::cases(), 'value'))->default(TipScheme::Seller->value)
                ->after('salary_percentage');
        });

        // Without a percentage, the one of the company counts.
        Schema::table('company_employees', function (Blueprint $table) {
            $table->decimal('salary_percentage', 5, 2)->unsigned()->nullable()->after('role');
        });

        // The last transaction of the company when the sale was made. Only a newer payment can pay for it, so an old
        // payment never counts as a tip. Times cannot do this, because Cities and the Dashboard use another clock.
        Schema::table('company_sales', function (Blueprint $table) {
            $table->unsignedBigInteger('after_transaction_id')->default(0)->after('request_id');
        });

        Schema::create('company_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('player_uuid');
            $table->date('week_start');
            $table->decimal('amount', 19, 2)->unsigned();
            $table->uuid('paid_by_player_uuid')->nullable();
            $table->timestamp('created_at')->nullable();

            // A week is paid once.
            $table->unique(['company_id', 'player_uuid', 'week_start']);
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreign('paid_by_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });

        // The amount is stored when the sale is paid, so another percentage or leaving the company does not change it.
        Schema::create('company_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('player_uuid');
            $table->foreignId('company_sale_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('kind', array_column(EarningKind::cases(), 'value'));
            $table->decimal('amount', 19, 2)->unsigned();
            // The Monday of the week, in Dutch time.
            $table->date('week_start');
            $table->foreignId('company_payout_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->unique(['company_sale_id', 'player_uuid', 'kind']);
            $table->index(['company_id', 'week_start']);
            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_earnings');
        Schema::dropIfExists('company_payouts');
        Schema::table('company_sales', fn (Blueprint $table) => $table->dropColumn('after_transaction_id'));
        Schema::table('company_employees', fn (Blueprint $table) => $table->dropColumn('salary_percentage'));
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['salary_percentage', 'tip_scheme']));
    }
};

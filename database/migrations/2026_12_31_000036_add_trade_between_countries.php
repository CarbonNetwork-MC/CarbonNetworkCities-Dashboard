<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const KINDS = [
        'stock_low', 'stock_critical', 'stock_empty', 'message', 'order_placed', 'order_ready', 'order_delivered', 'order_cancelled',
    ];

    private const NEW_KINDS = ['order_shipped', 'order_expected'];

    /**
     * Where items come from, and orders that a wholesaler in the country of the buyer receives. Cities reads
     * `receiver_company_id` before it closes a company.
     */
    public function up(): void
    {
        // An item without countries comes from everywhere.
        Schema::create('country_item', function (Blueprint $table) {
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('country_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();

            $table->primary(['item_id', 'country_id']);
        });

        Schema::table('countries', function (Blueprint $table) {
            $table->unsignedTinyInteger('delivery_days')->default(1);
        });

        // Only counts for a wholesaler. Without an amount it does not receive orders from other countries.
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('delivery_fee', 10, 2)->unsigned()->nullable()->after('country_id');
        });

        // Without a receiver, the buyer collects the order at the wholesaler.
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->foreignId('receiver_company_id')->nullable()->after('buyer_company_id')->constrained('companies')
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('delivery_fee', 10, 2)->unsigned()->default(0)->after('total');
            $table->timestamp('shipped_at')->nullable()->after('ready_by_player_uuid');
            $table->uuid('shipped_by_player_uuid')->nullable()->after('shipped_at');
            $table->timestamp('arrives_at')->nullable()->after('shipped_by_player_uuid');

            $table->foreign('shipped_by_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });

        Schema::table('company_notifications', function (Blueprint $table) {
            $table->enum('kind', [...self::KINDS, ...self::NEW_KINDS])->change();
        });
    }

    public function down(): void
    {
        DB::table('company_notifications')->whereIn('kind', self::NEW_KINDS)->delete();
        Schema::table('company_notifications', function (Blueprint $table) {
            $table->enum('kind', self::KINDS)->change();
        });
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->dropForeign(['shipped_by_player_uuid']);
            $table->dropConstrainedForeignId('receiver_company_id');
        });
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_fee', 'shipped_at', 'shipped_by_player_uuid', 'arrives_at']);
        });
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('delivery_fee'));
        Schema::table('countries', fn (Blueprint $table) => $table->dropColumn('delivery_days'));
        Schema::dropIfExists('country_item');
    }
};

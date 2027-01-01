<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NOTIFICATIONS = [
        'stock_low', 'stock_critical', 'stock_empty', 'message', 'order_placed', 'order_ready', 'order_delivered', 'order_cancelled',
        'order_shipped', 'order_expected',
    ];

    private const EARNINGS = ['salary', 'tip'];

    /** Wholesalers that bring an order to a plot of the buyer, and what the employee who drives earns with it. */
    public function up(): void
    {
        // Only counts for a wholesaler. Without an amount it does not bring orders.
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('shop_delivery_fee', 10, 2)->unsigned()->nullable()->after('delivery_fee');
        });

        // Without an amount, the buyer collects the order. The plot can be deleted while the order is open.
        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->decimal('shop_delivery_fee', 10, 2)->unsigned()->nullable()->after('delivery_fee');
            $table->foreignId('plot_id')->nullable()->after('shop_delivery_fee')->constrained()->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('taken_at')->nullable()->after('arrives_at');
            $table->uuid('driver_player_uuid')->nullable()->after('taken_at');

            $table->foreign('driver_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });

        // An earning comes from a sale or from an order.
        Schema::table('company_earnings', function (Blueprint $table) {
            $table->unsignedBigInteger('company_sale_id')->nullable()->change();
            $table->enum('kind', [...self::EARNINGS, 'delivery'])->change();
            $table->foreignId('wholesale_order_id')->nullable()->after('company_sale_id')->constrained()
                ->cascadeOnUpdate()->restrictOnDelete();

            $table->unique(['wholesale_order_id', 'player_uuid', 'kind']);
        });

        Schema::table('company_notifications', function (Blueprint $table) {
            $table->enum('kind', [...self::NOTIFICATIONS, 'order_driving'])->change();
        });
    }

    public function down(): void
    {
        DB::table('company_notifications')->where('kind', 'order_driving')->delete();
        Schema::table('company_notifications', function (Blueprint $table) {
            $table->enum('kind', self::NOTIFICATIONS)->change();
        });

        DB::table('company_earnings')->whereNotNull('wholesale_order_id')->delete();
        Schema::table('company_earnings', function (Blueprint $table) {
            $table->dropForeign(['wholesale_order_id']);
            $table->dropUnique(['wholesale_order_id', 'player_uuid', 'kind']);
        });
        Schema::table('company_earnings', fn (Blueprint $table) => $table->dropColumn('wholesale_order_id'));
        Schema::table('company_earnings', function (Blueprint $table) {
            $table->unsignedBigInteger('company_sale_id')->nullable(false)->change();
            $table->enum('kind', self::EARNINGS)->change();
        });

        Schema::table('wholesale_orders', function (Blueprint $table) {
            $table->dropForeign(['driver_player_uuid']);
            $table->dropConstrainedForeignId('plot_id');
        });
        Schema::table('wholesale_orders', fn (Blueprint $table) => $table->dropColumn(['shop_delivery_fee', 'taken_at', 'driver_player_uuid']));
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('shop_delivery_fee'));
    }
};

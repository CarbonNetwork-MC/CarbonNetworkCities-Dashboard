<?php

use App\Enums\CompanyNotificationKind;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REASONS = ['added', 'removed', 'sale', 'sale_cancelled'];

    /** Orders of shops at wholesalers, and notifications for companies. Cities reads the orders before it closes a company. */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('is_wholesaler')->default(false)->after('owner_player_uuid');
        });

        // Only counts for a wholesaler. Without a number there is no limit.
        Schema::table('company_products', function (Blueprint $table) {
            $table->unsignedInteger('max_per_order')->nullable()->after('stock');
        });

        // The money of an open order is in no account. It goes to the wholesaler when the items are handed over, or back
        // to the buyer when the order is cancelled.
        Schema::create('wholesale_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesaler_company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('buyer_company_id')->constrained('companies')->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('ordered_by_player_uuid')->nullable();
            $table->decimal('total', 19, 2)->unsigned();
            // One form can order at several wholesalers. Sending it twice stores the orders once.
            $table->uuid('request_id');
            $table->timestamp('ready_at')->nullable();
            $table->uuid('ready_by_player_uuid')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->uuid('delivered_by_player_uuid')->nullable();
            $table->uuid('collected_by_player_uuid')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->uuid('cancelled_by_player_uuid')->nullable();
            $table->timestamps();

            $table->unique(['request_id', 'wholesaler_company_id']);
            foreach (['ordered_by', 'ready_by', 'delivered_by', 'collected_by', 'cancelled_by'] as $column) {
                $table->foreign("{$column}_player_uuid")->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
            }
        });

        // The price is a copy, so an order stays the same when the wholesaler changes its price.
        Schema::create('wholesale_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wholesale_order_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('price', 10, 2)->unsigned();

            $table->unique(['wholesale_order_id', 'item_id']);
        });

        Schema::table('company_stock_changes', function (Blueprint $table) {
            $table->enum('reason', [...self::REASONS, 'order', 'order_cancelled', 'order_delivered'])->change();
            $table->foreignId('wholesale_order_id')->nullable()->after('company_sale_id')->constrained()
                ->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('company_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->enum('kind', array_column(CompanyNotificationKind::cases(), 'value'));
            // Only for the stock. There is one row per product, which goes away when the stock is fine again.
            $table->foreignId('item_id')->nullable()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('wholesale_order_id')->nullable()->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('message', 500)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->uuid('read_by_player_uuid')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->unique(['company_id', 'item_id']);
            $table->foreign('read_by_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_notifications');
        Schema::table('company_stock_changes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('wholesale_order_id');
        });
        Schema::table('company_stock_changes', function (Blueprint $table) {
            $table->enum('reason', self::REASONS)->change();
        });
        Schema::dropIfExists('wholesale_order_items');
        Schema::dropIfExists('wholesale_orders');
        Schema::table('company_products', fn (Blueprint $table) => $table->dropColumn('max_per_order'));
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('is_wholesaler'));
    }
};

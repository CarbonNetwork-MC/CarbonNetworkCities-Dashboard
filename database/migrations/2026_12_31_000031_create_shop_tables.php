<?php

use App\Enums\StockChangeReason;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The products of companies with their stock and sales. Only the Dashboard uses these tables.
     */
    public function up(): void
    {
        // A list to add many products to a company at once. The company gets a copy.
        Schema::create('item_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->timestamps();
        });

        Schema::create('item_group_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_group_id')->constrained()->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->decimal('base_price', 10, 2)->unsigned();
            $table->boolean('is_sellable')->default(true);
            $table->timestamps();

            $table->unique(['item_group_id', 'item_id']);
        });

        Schema::create('company_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            // Staff choose the advised price, and the company its own price.
            $table->decimal('base_price', 10, 2)->unsigned();
            $table->decimal('price', 10, 2)->unsigned();
            $table->boolean('is_sellable')->default(true);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedInteger('preferred_stock')->default(0);
            $table->unsignedInteger('warning_stock')->default(0);
            $table->unsignedInteger('critical_stock')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'item_id']);
        });

        Schema::create('company_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->uuid('seller_player_uuid')->nullable();
            $table->decimal('total', 19, 2)->unsigned();
            // Sending the form twice stores one sale.
            $table->uuid('request_id')->unique();
            // Unique, so one payment never pays for two sales.
            $table->foreignId('company_bank_transaction_id')->nullable()->unique()->constrained()
                ->cascadeOnUpdate()->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign('seller_player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });

        // The price is a copy, so an old sale stays the same when the company changes its price.
        Schema::create('company_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_sale_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('price', 10, 2)->unsigned();

            $table->unique(['company_sale_id', 'item_id']);
        });

        // It has the item instead of the product, so the history stays when staff remove the product. Rows are only added.
        Schema::create('company_stock_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->enum('reason', array_column(StockChangeReason::cases(), 'value'));
            $table->integer('quantity');
            $table->unsignedInteger('stock_after');
            $table->foreignId('company_sale_id')->nullable()->constrained()->cascadeOnUpdate()->restrictOnDelete();
            $table->string('note', 100)->nullable();
            $table->uuid('player_uuid')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('player_uuid')->references('uuid')->on('players')->cascadeOnUpdate()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_stock_changes');
        Schema::dropIfExists('company_sale_items');
        Schema::dropIfExists('company_sales');
        Schema::dropIfExists('company_products');
        Schema::dropIfExists('item_group_items');
        Schema::dropIfExists('item_groups');
    }
};

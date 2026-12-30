<?php

namespace App\Actions\Shop;

use App\Actions\World\ChangePlot;
use App\Enums\StockChangeReason;
use App\Models\CompanyBankTransaction;
use App\Models\CompanySale;
use App\Models\Player;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateSale
{
    /**
     * Stores what a customer wants to buy. The server decides the prices, and the items leave the stock at once so
     * that nobody else can sell them.
     *
     * @param  string  $customerName  the player who pays
     * @param  array<int, int<1, max>>  $quantities  by the ID of the product
     * @param  string  $requestId  a UUID that is unique for this sale
     *
     * @throws ValidationException when the customer is unknown, a product cannot be sold, there is not enough stock or everything is free
     */
    public function handle(Player $player, int $companyId, string $customerName, array $quantities, string $requestId): CompanySale
    {
        return DB::transaction(function () use ($player, $companyId, $customerName, $quantities, $requestId): CompanySale {
            $company = Shop::lock($player, $companyId);
            $existing = $company->sales()->where('request_id', $requestId)->first();
            if ($existing !== null) {
                return $existing;
            }

            $customer = ChangePlot::player($customerName, 'customer');
            $products = $company->products()->with('item')->whereKey(array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
            if ($quantities === [] || $products->count() !== count($quantities)
                || $products->contains(fn ($product): bool => ! $product->canBeSold())) {
                throw ValidationException::withMessages(['quantities' => __('dashboard.shop.not_for_sale')]);
            }
            $total = $products->sum(fn ($product): int => Money::toCents($product->price) * $quantities[$product->id]);
            if ($total === 0) {
                throw ValidationException::withMessages(['quantities' => __('dashboard.shop.nothing_to_pay')]);
            }

            $sale = $company->sales()->create([
                'seller_player_uuid' => $player->uuid, 'customer_player_uuid' => $customer->uuid,
                'total' => Money::fromCents($total), 'request_id' => $requestId,
                'after_transaction_id' => (int) CompanyBankTransaction::query()
                    ->whereIn('company_bank_account_id', $company->bankAccounts()->select('id'))->max('id'),
            ]);
            foreach ($products as $product) {
                $quantity = $quantities[$product->id];
                $sale->items()->create(['item_id' => $product->item_id, 'quantity' => $quantity, 'price' => $product->price]);
                Shop::changeStock($product, $player, StockChangeReason::Sale, -$quantity, 'quantities', $sale);
            }

            return $sale;
        });
    }
}

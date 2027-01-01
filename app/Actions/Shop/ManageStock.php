<?php

namespace App\Actions\Shop;

use App\Enums\StockChangeReason;
use App\Models\CompanyProduct;
use App\Models\Player;
use App\Support\CompanyNotifications;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** What the owner and managers can change of a product. */
class ManageStock
{
    /**
     * Existing sales keep their price.
     *
     * @param  string  $price  at least zero, with at most two decimals
     * @param  int<1, max>|null  $maxPerOrder  only counts for a wholesaler; null for no limit
     */
    public function saveSettings(
        Player $player, int $companyId, int $productId, string $price, int $preferred, int $warning, int $critical,
        ?int $maxPerOrder = null,
    ): void {
        DB::transaction(function () use ($player, $companyId, $productId, $price, $preferred, $warning, $critical, $maxPerOrder): void {
            $product = self::product($player, $companyId, $productId);
            $product->update([
                'price' => $price,
                'preferred_stock' => $preferred,
                'warning_stock' => $warning,
                'critical_stock' => $critical,
                'max_per_order' => $maxPerOrder,
            ]);
            CompanyNotifications::stock($product);
        });
    }

    /**
     * @param  int<1, max>  $quantity
     *
     * @throws ValidationException when there would be too few or too many items, or the company must order the item
     */
    public function change(Player $player, int $companyId, int $productId, bool $add, int $quantity, ?string $note): void
    {
        DB::transaction(function () use ($player, $companyId, $productId, $add, $quantity, $note): void {
            $product = self::product($player, $companyId, $productId);
            if ($add) {
                self::checkSource($product, 'quantity');
            }
            Shop::changeStock(
                $product, $player,
                $add ? StockChangeReason::Added : StockChangeReason::Removed, $add ? $quantity : -$quantity, 'quantity',
                note: $note,
            );
        });
    }

    /**
     * Saves the counted stock of many products. Nothing changes when one product has another stock than the form showed,
     * because a sale in the meantime would be lost.
     *
     * @param  array<int, int>  $shown  the stock in the form, by the ID of the product
     * @param  array<int, int<0, max>>  $counts  the new stock, by the ID of the product
     * @return int how many products changed
     *
     * @throws ValidationException when the stock of a product changed in the meantime, or the company must order the item
     */
    public function count(Player $player, int $companyId, array $shown, array $counts): int
    {
        return DB::transaction(function () use ($player, $companyId, $shown, $counts): int {
            $company = Shop::lock($player, $companyId, managersOnly: true);
            $changed = array_filter($counts, fn (int $count, int $id): bool => $count !== $shown[$id], ARRAY_FILTER_USE_BOTH);
            $products = $company->products()->with('item.countries')->whereKey(array_keys($changed))->orderBy('id')->lockForUpdate()->get();
            foreach ($products as $product) {
                if ($product->stock !== $shown[$product->id]) {
                    throw ValidationException::withMessages([
                        "counts.{$product->id}" => __('dashboard.shop.stock_moved', ['stock' => $product->stock]),
                    ]);
                }
                $difference = $counts[$product->id] - $product->stock;
                if ($difference > 0) {
                    self::checkSource($product, "counts.{$product->id}");
                }
                Shop::changeStock(
                    $product, $player, $difference > 0 ? StockChangeReason::Added : StockChangeReason::Removed,
                    $difference, "counts.{$product->id}",
                );
            }

            return $products->count();
        });
    }

    /** Otherwise nobody needs to trade with the country that the item comes from. */
    private static function checkSource(CompanyProduct $product, string $field): void
    {
        if (! $product->company->isSourceOf($product->item)) {
            throw ValidationException::withMessages([$field => __('dashboard.trade.only_by_order')]);
        }
    }

    private static function product(Player $player, int $companyId, int $productId): CompanyProduct
    {
        return Shop::lock($player, $companyId, managersOnly: true)->products()->with('item')
            ->lockForUpdate()->findOrFail($productId);
    }
}

<?php

namespace App\Actions\Shop;

use App\Actions\Companies\ChangeCompany;
use App\Enums\StockChangeReason;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\CompanySale;
use App\Models\Player;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * What the actions of a shop share. Every action locks the company first, so changes of its stock and sales run one
 * after the other. Call the methods in a transaction.
 */
class Shop
{
    /** High enough for every shop, and far below the limit of the column. */
    public const MAX_STOCK = 1_000_000;

    /**
     * Checks the role after the lock, because someone can be fired at the same moment.
     *
     * @throws AuthorizationException when the player may not do this
     * @throws ValidationException when the company is closed
     */
    public static function lock(Player $player, int $companyId, bool $managersOnly = false): Company
    {
        $company = ChangeCompany::lock($companyId);
        $role = $company->roleOf($player);
        throw_if($role === null || ($managersOnly && $role === 'employee'), AuthorizationException::class);

        return $company;
    }

    /**
     * Employees only change their own sales.
     *
     * @throws AuthorizationException when it is a sale of someone else
     * @throws ValidationException when the sale is already paid or cancelled
     */
    public static function openSale(Company $company, Player $player, int $saleId): CompanySale
    {
        $sale = CompanySale::query()->whereBelongsTo($company)->lockForUpdate()->findOrFail($saleId);
        throw_if(
            $company->roleOf($player) === 'employee' && $sale->seller_player_uuid !== $player->uuid,
            AuthorizationException::class,
        );
        if ($sale->status() !== 'open') {
            throw ValidationException::withMessages(['sale' => __('dashboard.shop.sale_not_open')]);
        }

        return $sale;
    }

    /**
     * Changes the stock and adds a row to its history.
     *
     * @param  int  $quantity  less than zero to take items
     * @param  string  $field  gets the error
     *
     * @throws ValidationException when there would be too few or too many items
     */
    public static function changeStock(
        CompanyProduct $product, Player $player, StockChangeReason $reason, int $quantity, string $field,
        ?CompanySale $sale = null, ?string $note = null,
    ): void {
        $stock = $product->stock + $quantity;
        if ($stock < 0) {
            throw ValidationException::withMessages([
                $field => __('dashboard.shop.not_enough_stock', ['item' => $product->item->plainName(), 'stock' => $product->stock]),
            ]);
        }
        // Items of a cancelled sale always come back.
        if ($stock > self::MAX_STOCK && $sale === null) {
            throw ValidationException::withMessages([$field => __('dashboard.shop.too_much_stock', ['max' => self::MAX_STOCK])]);
        }

        $product->update(['stock' => $stock]);
        $product->company->stockChanges()->create([
            'item_id' => $product->item_id,
            'reason' => $reason,
            'quantity' => $quantity,
            'stock_after' => $stock,
            'company_sale_id' => $sale?->id,
            'note' => $note,
            'player_uuid' => $player->uuid,
        ]);
    }
}

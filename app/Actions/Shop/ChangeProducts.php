<?php

namespace App\Actions\Shop;

use App\Actions\Companies\ChangeCompany;
use App\Enums\AuditAction;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\User;
use App\Models\WholesaleOrder;
use App\Support\StaffAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Lets staff decide what a company sells. The company only chooses its own prices. */
class ChangeProducts
{
    /**
     * @param  string  $basePrice  at least zero, with at most two decimals
     *
     * @throws ValidationException when the company has the item already, or it cannot be sold, does not fit the type
     *                             or comes from another country than the wholesaler
     */
    public function add(User $actor, int $companyId, int $itemId, string $basePrice, bool $isSellable): void
    {
        DB::transaction(function () use ($actor, $companyId, $itemId, $basePrice, $isSellable): void {
            $company = ChangeCompany::lock($companyId);
            $item = Item::query()->find($itemId);
            if ($item === null || ! $item->isGrantable()) {
                throw ValidationException::withMessages(['itemId' => __('dashboard.shop.item_unavailable')]);
            }
            if (! $company->fitsType($item)) {
                throw ValidationException::withMessages(['itemId' => __('dashboard.types.item_not_allowed')]);
            }
            if (! $company->mayGet($item)) {
                throw ValidationException::withMessages(['itemId' => __('dashboard.trade.other_country')]);
            }
            if ($company->products()->where('item_id', $itemId)->exists()) {
                throw ValidationException::withMessages(['itemId' => __('dashboard.shop.already_added')]);
            }
            self::create($actor, $company, $item, $basePrice, $isSellable);
        });
    }

    /**
     * Copies the items that the company does not have yet, except those that do not fit its type or country. Its other
     * products stay as they are.
     *
     * @return array{int, int} how many products were added, and how many do not fit
     */
    public function addGroup(User $actor, int $companyId, int $groupId): array
    {
        return DB::transaction(function () use ($actor, $companyId, $groupId): array {
            $company = ChangeCompany::lock($companyId);
            $group = ItemGroup::query()->with('items.countries')->find($groupId)
                ?? throw ValidationException::withMessages(['groupId' => __('dashboard.shop.group_not_found')]);
            $items = $group->items
                ->except($company->products()->pluck('item_id')->all())
                ->filter(fn (Item $item): bool => $item->isGrantable());
            [$items, $refused] = $items->partition(fn (Item $item): bool => $company->mayGet($item));
            foreach ($items as $item) {
                $values = $item->getRelationValue('pivot');
                self::create($actor, $company, $item, (string) $values->base_price, (bool) $values->is_sellable);
            }

            return [$items->count(), $refused->count()];
        });
    }

    /** Returns false when nothing changed. The company keeps its own price. */
    public function change(User $actor, int $companyId, int $productId, string $basePrice, bool $isSellable): bool
    {
        return DB::transaction(function () use ($actor, $companyId, $productId, $basePrice, $isSellable): bool {
            $product = self::product($companyId, $productId);
            $before = self::values($product);
            $product->fill(['base_price' => $basePrice, 'is_sellable' => $isSellable]);
            if (! $product->isDirty()) {
                return false;
            }

            $product->save();
            $after = self::values($product);
            StaffAudit::record(
                $actor, AuditAction::CompanyProductChanged, $product,
                array_diff_assoc($before, $after), array_diff_assoc($after, $before),
            );

            return true;
        });
    }

    /**
     * Removes a product. The sales and the history of the stock stay.
     *
     * @throws ValidationException when there is stock left, or an open sale or order that can still change the stock
     */
    public function remove(User $actor, int $companyId, int $productId): void
    {
        DB::transaction(function () use ($actor, $companyId, $productId): void {
            $product = self::product($companyId, $productId);
            $inOpenSale = $product->company->sales()->whereNull('paid_at')->whereNull('cancelled_at')
                ->whereRelation('items', 'item_id', $product->item_id)->exists();
            $inOpenOrder = WholesaleOrder::query()->open()->whereRelation('items', 'item_id', $product->item_id)
                ->where(fn (Builder $query) => $query->where('buyer_company_id', $companyId)->orWhere('wholesaler_company_id', $companyId))
                ->exists();
            if ($product->stock > 0 || $inOpenSale || $inOpenOrder) {
                throw ValidationException::withMessages(['product' => __('dashboard.shop.still_used')]);
            }

            $before = self::values($product);
            $product->company->notifications()->where('item_id', $product->item_id)->delete();
            $product->delete();
            StaffAudit::record($actor, AuditAction::CompanyProductRemoved, $product, before: $before);
        });
    }

    private static function create(User $actor, Company $company, Item $item, string $basePrice, bool $isSellable): void
    {
        $product = $company->products()->create([
            'item_id' => $item->id, 'base_price' => $basePrice, 'price' => $basePrice, 'is_sellable' => $isSellable,
        ]);
        StaffAudit::record($actor, AuditAction::CompanyProductAdded, $product, after: self::values($product));
    }

    private static function product(int $companyId, int $productId): CompanyProduct
    {
        return ChangeCompany::lock($companyId)->products()->with('item')->lockForUpdate()->findOrFail($productId);
    }

    /** @return array{base_price: string, is_sellable: bool} */
    private static function values(CompanyProduct $product): array
    {
        return ['base_price' => $product->base_price, 'is_sellable' => $product->is_sellable];
    }
}

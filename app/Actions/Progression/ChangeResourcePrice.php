<?php

namespace App\Actions\Progression;

use App\Enums\AuditAction;
use App\Models\Item;
use App\Models\ResourcePrice;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

/** Changes what traders pay for an item. */
class ChangeResourcePrice
{
    /** The same maximum as `/trader price` in Cities. */
    public const MAX_CENTS = 100_000_00;

    public function __construct(private readonly ChangeProgression $changeProgression) {}

    /**
     * @return bool false when the item already had this price
     *
     * @throws ValidationException when players cannot sell the item
     */
    public function set(User $actor, int $itemId, int $cents): bool
    {
        return $this->changeProgression->handle(
            ChangeProgression::PRICES,
            function () use ($actor, $itemId, $cents): ?ResourcePrice {
                if (Item::query()->lockForUpdate()->find($itemId)?->isSellable() !== true) {
                    throw ValidationException::withMessages(['item' => __('dashboard.progression.item_unavailable')]);
                }
                $price = ResourcePrice::query()->where('item_id', $itemId)->lockForUpdate()->first();
                if ($price !== null) {
                    return StaffAudit::save($actor, AuditAction::ResourcePriceChanged, $price->fill(['price_cents' => $cents]));
                }
                $price = ResourcePrice::query()->create(['item_id' => $itemId, 'price_cents' => $cents]);
                StaffAudit::record($actor, AuditAction::ResourcePriceAdded, $price, after: StaffAudit::values($price));

                return $price;
            },
        );
    }

    /** Players can no longer sell the item after this. */
    public function delete(User $actor, int $priceId): void
    {
        $this->changeProgression->handle(ChangeProgression::PRICES, fn (): ResourcePrice => StaffAudit::delete(
            $actor, AuditAction::ResourcePriceRemoved, ResourcePrice::query()->with('item')->lockForUpdate()->findOrFail($priceId),
        ));
    }
}

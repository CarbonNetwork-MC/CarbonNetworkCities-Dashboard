<?php

namespace App\Actions\Items;

use App\Enums\AuditAction;
use App\Models\Item;
use App\Models\User;
use App\Support\ItemUsage;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

class SetItemEnabled
{
    public function __construct(private readonly ChangeItems $changeItems) {}

    /**
     * Turns an item on or off. Items are never deleted, because players can still have them.
     *
     * @return bool false when nothing changed
     *
     * @throws ValidationException when Cities needs the item, or the food has no spoiled item to turn into
     */
    public function handle(User $actor, int $itemId, bool $enabled): bool
    {
        return $this->changeItems->handle(function () use ($actor, $itemId, $enabled): ?Item {
            $items = Item::query()->orderBy('id')->lockForUpdate()->get();
            $item = $items->findOrFail($itemId);
            if ($item->enabled === $enabled) {
                return null;
            }
            $reason = $enabled ? null : ItemUsage::neededFor($item);
            if ($reason !== null) {
                throw ValidationException::withMessages(['enabled' => __("dashboard.items.needed_for.{$reason}")]);
            }
            $spoiledId = $item->spoiledItemId();
            if ($enabled && $spoiledId !== null && $items->find($spoiledId)?->canReplaceFood() !== true) {
                throw ValidationException::withMessages(['enabled' => __('dashboard.items.spoiled_unavailable')]);
            }

            $item->update(['enabled' => $enabled]);
            StaffAudit::record($actor, $enabled ? AuditAction::ItemTurnedOn : AuditAction::ItemTurnedOff, $item);

            return $item;
        }) !== null;
    }
}

<?php

namespace App\Actions\Shop;

use App\Enums\AuditAction;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveItemGroup
{
    /**
     * Creates a group, or changes one. Companies that got their products from it do not change.
     *
     * @param  int|null  $groupId  null for a new group
     * @param  array<int, array{base_price: string, is_sellable: bool}>  $items  by the ID of the item
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the name is in use or an item cannot be sold
     */
    public function handle(User $actor, ?int $groupId, string $name, array $items): bool
    {
        return DB::transaction(function () use ($actor, $groupId, $name, $items): bool {
            // Locks every group, so two new groups cannot get the same name.
            $groups = ItemGroup::query()->lockForUpdate()->get();
            $group = $groupId === null ? new ItemGroup : $groups->findOrFail($groupId);
            if ($groups->where('id', '!==', $group->id)->contains(fn (ItemGroup $other): bool => mb_strtolower($other->name) === mb_strtolower($name))) {
                throw ValidationException::withMessages(['name' => __('dashboard.shop.group_name_taken')]);
            }
            $current = $group->items()->pluck('items.id')->all();
            // An item that was turned off later may stay in the group.
            $usable = Item::query()->findMany(array_keys($items))
                ->filter(fn (Item $item): bool => $item->isGrantable() || in_array($item->id, $current, true));
            if ($usable->count() !== count($items)) {
                throw ValidationException::withMessages(['items' => __('dashboard.shop.item_unavailable')]);
            }

            $before = $group->exists ? self::values($group) : null;
            $group->name = $name;
            $group->save();
            $group->items()->sync($items);
            $after = self::values($group);
            if ($before === $after) {
                return false;
            }
            StaffAudit::record(
                $actor, $before === null ? AuditAction::ItemGroupCreated : AuditAction::ItemGroupChanged, $group,
                $before, $after,
            );

            return true;
        });
    }

    public function delete(User $actor, int $groupId): void
    {
        DB::transaction(function () use ($actor, $groupId): void {
            $group = ItemGroup::query()->lockForUpdate()->findOrFail($groupId);
            $before = self::values($group);
            $group->delete();
            StaffAudit::record($actor, AuditAction::ItemGroupDeleted, $group, before: $before);
        });
    }

    /** @return array{name: string, items: string} */
    private static function values(ItemGroup $group): array
    {
        return [
            'name' => $group->name,
            'items' => $group->items()->orderBy('items.id')->get()->map(function (Item $item): string {
                $values = $item->getRelationValue('pivot');
                $price = number_format((float) $values->base_price, 2, '.', '');

                return "{$item->internal_id} {$price}".($values->is_sellable ? '' : ' (not sellable)');
            })->implode(', '),
        ];
    }
}

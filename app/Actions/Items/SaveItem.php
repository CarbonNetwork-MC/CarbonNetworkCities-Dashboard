<?php

namespace App\Actions\Items;

use App\Enums\AuditAction;
use App\Enums\ItemKind;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;
use stdClass;

/**
 * @phpstan-type ItemValues array{
 *     category_id: int,
 *     display_name: string,
 *     material: string,
 *     lore: list<string>,
 *     item_model: string|null,
 *     placement: array{area: string, width: int, height: float}|null,
 *     food: array{shelf_life_seconds: int, normal_decay_rate: float, refrigerated_decay_rate: float, frozen_decay_rate: float, spoiled_item_definition_id: int|null}|null,
 *     tool: array{profession: string, required_level: int, speed: float, level_reward: bool}|null,
 *     country_ids: list<int>,
 * }
 */
class SaveItem
{
    public const NAMESPACE = 'carbonnetwork:';

    public function __construct(private readonly ChangeItems $changeItems) {}

    /**
     * Creates an item that is turned on.
     *
     * @param  string  $key  the part of the ID after `carbonnetwork:`
     * @param  ItemValues  $values  `food` and `tool` only count for their own kind
     *
     * @throws ValidationException when the ID is in use, or the category or spoiled item cannot be used
     */
    public function create(User $actor, string $key, ItemKind $kind, array $values): Item
    {
        abort_unless(in_array($kind, ItemKind::creatable(), true), 422);

        return $this->changeItems->handle(function () use ($actor, $key, $kind, $values): Item {
            // Locks every item, so two new items cannot get the same ID and a spoiled item stays on.
            $items = Item::query()->orderBy('id')->lockForUpdate()->get();
            if ($items->contains('internal_id', self::NAMESPACE.$key)) {
                throw ValidationException::withMessages(['key' => __('dashboard.items.key_taken')]);
            }
            $item = new Item(['internal_id' => self::NAMESPACE.$key, 'enabled' => true]);
            $item->creatorUser()->associate($actor);
            $this->fill($item, $kind, $values);
            $item->save();
            $item->countries()->sync($values['country_ids']);
            StaffAudit::record($actor, AuditAction::ItemCreated, $item, after: $item->auditValues());

            return $item;
        }) ?? throw new \LogicException('A new item is always a change.');
    }

    /**
     * Changes an item. The ID and the kind stay, and so does the value of cash.
     *
     * @param  ItemValues  $values
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the category or spoiled item cannot be used
     */
    public function update(User $actor, int $itemId, array $values): bool
    {
        return $this->changeItems->handle(function () use ($actor, $itemId, $values): ?Item {
            $item = Item::query()->orderBy('id')->lockForUpdate()->get()->findOrFail($itemId);
            $before = $item->auditValues();
            $this->fill($item, $item->kind(), $values);
            $countries = $item->countries()->sync($values['country_ids']);
            if (! $item->isDirty() && array_filter($countries) === []) {
                return null;
            }

            $item->save();
            $after = $item->auditValues();
            StaffAudit::record(
                $actor, AuditAction::ItemChanged, $item,
                before: array_diff_assoc($before, $after), after: array_diff_assoc($after, $before),
            );

            return $item;
        }) !== null;
    }

    /** @param  ItemValues  $values */
    private function fill(Item $item, ItemKind $kind, array $values): void
    {
        $category = ItemCategory::query()->sharedLock()->find($values['category_id']);
        if ($category === null) {
            throw ValidationException::withMessages(['category' => __('dashboard.items.category_gone')]);
        }
        $item->category()->associate($category);
        $item->fill(['display_name' => $values['display_name'], 'material' => $values['material']]);

        // Everything that the form does not know stays in the data.
        $data = $item->data ?? [];
        if ($kind->hasLore()) {
            $data['lore'] = $values['lore'] === [] ? null : $values['lore'];
        }
        $data['item_model'] = $values['item_model'];
        if ($kind->isPlaceable()) {
            $data['placement'] = $values['placement'];
        }
        if ($kind === ItemKind::Food) {
            abort_if($values['food'] === null, 422);
            $spoiledId = $values['food']['spoiled_item_definition_id'];
            if ($spoiledId !== null && Item::query()->find($spoiledId)?->canReplaceFood() !== true) {
                throw ValidationException::withMessages(['spoiled' => __('dashboard.items.spoiled_unavailable')]);
            }
            $data['food'] = [...($data['food'] ?? []), ...$values['food']];
        }
        if ($kind === ItemKind::Tool) {
            abort_if($values['tool'] === null, 422);
            $data['tool'] = [...($data['tool'] ?? []), ...$values['tool']];
        }
        $data = array_filter($data, fn (mixed $value): bool => $value !== null);

        // Cities only reads a JSON object, and PHP writes an empty array as a list.
        if ($data !== ($item->data ?? [])) {
            $item->setAttribute('data', $data === [] ? new stdClass : $data);
        } elseif (! $item->exists) {
            $item->setAttribute('data', new stdClass);
        }
    }
}

<?php

namespace App\Support;

use App\Enums\ItemKind;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\MineOre;
use App\Models\PlacedItem;
use App\Models\ResourcePrice;
use Illuminate\Support\Facades\DB;

/** Where an item is used. The items that players carry are in their inventory, which the Dashboard cannot read. */
class ItemUsage
{
    /** @return array<string, int> only what is used, by the key of its text in the language files */
    public static function counts(Item $item): array
    {
        return array_filter([
            'companies' => DB::table('company_products')->where('item_id', $item->id)->count(),
            'groups' => DB::table('item_group_items')->where('item_id', $item->id)->count(),
            'ores' => self::ores($item),
            'gems' => self::gems($item),
            'prices' => ResourcePrice::query()->where('item_id', $item->id)->count(),
            'foods' => self::foods($item),
            'grants' => $item->playerGrants()->whereNull('claimed_at')->count(),
            'placed' => PlacedItem::query()->where('item_id', $item->id)->count(),
        ]);
    }

    /**
     * Returns why Cities needs the item, or null when it can be turned off.
     *
     * @return 'card'|'cash'|'starter'|'ores'|'gems'|'foods'|null
     */
    public static function neededFor(Item $item): ?string
    {
        return match (true) {
            $item->kind() === ItemKind::Card => 'card',
            $item->kind() === ItemKind::Cash => 'cash',
            in_array($item->internal_id, array_column(config('cities.starter.grants'), 'item_internal_id'), true) => 'starter',
            self::ores($item) > 0 => 'ores',
            self::gems($item) > 0 => 'gems',
            self::foods($item) > 0 => 'foods',
            default => null,
        };
    }

    private static function ores(Item $item): int
    {
        return MineOre::query()->where('item_id', $item->id)->count();
    }

    private static function gems(Item $item): int
    {
        return GemItem::query()->where('item_id', $item->id)->count();
    }

    /** Counts the food that turns into this item when it spoils. Food that is turned off does not need it. */
    private static function foods(Item $item): int
    {
        return Item::query()->where('enabled', true)->get()
            ->filter(fn (Item $food): bool => $food->spoiledItemId() === $item->id)->count();
    }
}

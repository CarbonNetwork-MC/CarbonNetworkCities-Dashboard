<?php

namespace App\Support;

use App\Models\Item;
use App\Models\Player;
use App\Models\ResourceSale;

/** What a player sold to traders. */
class ResourceIncome
{
    /**
     * Returns every item that the player sold, with the one that gave the most money first.
     *
     * @return list<array{name: string, quantity: int, cents: int}>
     */
    public static function of(Player $player): array
    {
        $rows = ResourceSale::query()->where('player_uuid', $player->uuid)
            ->selectRaw('item_id, SUM(quantity) AS quantity, SUM(quantity * price_cents) AS cents')
            ->groupBy('item_id')->toBase()->get();
        $items = Item::query()->whereKey($rows->pluck('item_id'))->get()->keyBy('id');

        return array_values($rows->map(fn (object $row): array => [
            'name' => $items->get($row->item_id)?->plainName() ?? '–',
            'quantity' => (int) $row->quantity,
            'cents' => (int) $row->cents,
        ])->sortByDesc('cents')->all());
    }
}

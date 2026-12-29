<?php

use App\Models\Item;
use App\Models\PlacedItem;
use App\Models\Player;
use Database\Seeders\ItemCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function placeSchrikhek(array $attributes = []): PlacedItem
{
    return PlacedItem::query()->create([
        'item_id' => Item::query()->where('internal_id', 'carbonnetwork:schrikhek')->sole()->id,
        'item_data' => 'aXRlbQ==',
        'world' => 'netherlands',
        'x' => 10,
        'y' => 64.5,
        'z' => -20,
        'yaw' => -135,
        'width' => 3,
        'height' => 1.1,
        ...$attributes,
    ])->fresh();
}

it('keeps where an item stands and who placed it', function () {
    $this->seed(ItemCatalogSeeder::class);
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Builder']);

    $placed = placeSchrikhek(['placed_by_player_uuid' => $player->uuid]);

    expect($placed->placer->is($player))->toBeTrue()
        ->and($placed->y)->toBe(64.5)
        ->and($placed->yaw)->toBe(-135.0)
        ->and($placed->plot)->toBeNull()
        ->and(fn () => $placed->item->delete())->toThrow(QueryException::class);

    $player->delete();

    expect($placed->fresh()->placer)->toBeNull();
});

it('keeps a plot with placed items', function () {
    $this->seed(ItemCatalogSeeder::class);
    $plotId = createPlot()->id;
    $placed = placeSchrikhek(['plot_id' => $plotId]);

    expect(fn () => DB::table('plots')->delete($plotId))->toThrow(QueryException::class);

    $placed->delete();

    expect(DB::table('plots')->delete($plotId))->toBe(1);
});

it('allows the schrikhek on the street only', function () {
    $this->seed(ItemCatalogSeeder::class);

    expect(Item::query()->get()->pluck('data.placement', 'internal_id')->filter()->all())
        ->toEqual(['carbonnetwork:schrikhek' => ['area' => 'street', 'width' => 3, 'height' => 1.1]]);
});

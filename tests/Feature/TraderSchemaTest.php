<?php

use App\Models\Item;
use App\Models\Player;
use App\Models\ResourcePrice;
use App\Models\ResourceSale;
use App\Models\TraderNpc;
use Database\Seeders\MiningSeeder;
use Database\Seeders\ResourcePriceSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

it('seeds a price for the resources that exist and keeps what staff changed', function () {
    $this->seed([MiningSeeder::class, ResourcePriceSeeder::class]);
    $coal = Item::query()->where('internal_id', 'carbonnetwork:coal')->sole();

    expect(ResourcePrice::query()->count())->toBe(10)
        ->and(ResourcePrice::query()->whereBelongsTo($coal)->sole()->price_cents)->toBe(50);

    ResourcePrice::query()->whereBelongsTo($coal)->update(['price_cents' => 75]);
    ResourcePrice::query()->whereRelation('item', 'internal_id', 'carbonnetwork:diamond')->delete();
    $this->seed(ResourcePriceSeeder::class);

    expect(ResourcePrice::query()->count())->toBe(9)
        ->and(ResourcePrice::query()->whereBelongsTo($coal)->sole()->price_cents)->toBe(75)
        ->and(fn () => ResourcePrice::query()->create(['item_id' => $coal->id, 'price_cents' => 1]))->toThrow(QueryException::class);
});

it('keeps a sale and its item after the player is removed', function () {
    $this->seed(MiningSeeder::class);
    $coal = Item::query()->where('internal_id', 'carbonnetwork:coal')->sole();
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Miner']);

    $sale = ResourceSale::query()->create([
        'item_id' => $coal->id, 'player_uuid' => $player->uuid, 'quantity' => 128, 'price_cents' => 50,
    ])->fresh();

    expect($sale->item->is($coal))->toBeTrue()
        ->and($sale->player->is($player))->toBeTrue()
        ->and($sale->created_at)->not->toBeNull()
        ->and(fn () => $coal->delete())->toThrow(QueryException::class);

    $player->delete();

    expect($sale->fresh()->player)->toBeNull()
        ->and($sale->fresh()->quantity)->toBe(128);
});

it('stores a trader with and without a skin', function () {
    $npc = TraderNpc::query()->create([
        'display_name' => 'Trader', 'world' => 'nederland', 'x' => 0.5, 'y' => 64, 'z' => -3.25, 'yaw' => -90,
    ])->fresh();

    expect($npc->skin_value)->toBeNull()
        ->and($npc->z)->toBe(-3.25);

    $npc->update(['skin_value' => str_repeat('a', 2000), 'skin_signature' => str_repeat('b', 1000)]);

    expect($npc->fresh()->skin_value)->toHaveLength(2000);
});

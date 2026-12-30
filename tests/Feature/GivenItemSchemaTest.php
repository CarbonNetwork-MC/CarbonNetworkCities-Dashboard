<?php

use App\Models\GivenItem;
use App\Models\Item;
use App\Models\Player;
use Database\Seeders\ItemCatalogSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

it('records who gave which item to whom, and keeps the item', function () {
    $this->seed(ItemCatalogSeeder::class);
    $item = Item::query()->where('internal_id', 'carbonnetwork:schrikhek')->sole();
    $player = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Builder']);
    $staff = Player::query()->create(['uuid' => (string) Str::uuid(), 'username' => 'Staff']);

    $given = GivenItem::query()->create([
        'item_id' => $item->id,
        'quantity' => 64,
        'player_uuid' => $player->uuid,
        'given_by_player_uuid' => $staff->uuid,
    ])->fresh();

    expect($given->item->is($item))->toBeTrue()
        ->and($given->quantity)->toBe(64)
        ->and($given->player->is($player))->toBeTrue()
        ->and($given->giver->is($staff))->toBeTrue()
        ->and($given->created_at)->not->toBeNull()
        ->and(fn () => $item->delete())->toThrow(QueryException::class);

    $staff->delete();

    expect($given->fresh()->giver)->toBeNull();
});

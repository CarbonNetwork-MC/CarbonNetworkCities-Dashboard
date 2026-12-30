<?php

use App\Enums\Profession;
use App\Models\Item;
use App\Models\MineItemStatistic;
use App\Models\MineStatistic;
use App\Models\ProgressionStatistic;
use Database\Seeders\MiningSeeder;
use Illuminate\Database\QueryException;

it('keeps one row per mine and hour', function () {
    $row = ['mine_name' => 'city-park', 'hour' => '2026-12-29 10:00:00', 'player_seconds' => 90, 'blocks' => 40];
    MineStatistic::query()->create($row);

    $stored = MineStatistic::query()->sole();
    expect($stored->hour->toDateTimeString())->toBe('2026-12-29 10:00:00')
        ->and($stored->peak_players)->toBe(0)
        ->and(fn () => MineStatistic::query()->create($row))->toThrow(QueryException::class);
});

it('removes the numbers of a deleted item', function () {
    $this->seed(MiningSeeder::class);
    $item = Item::query()->where('internal_id', 'carbonnetwork:stone_pickaxe')->sole();
    $row = ['mine_name' => 'city-park', 'hour' => '2026-12-29 10:00:00', 'item_id' => $item->id, 'amount' => 3];
    MineItemStatistic::query()->create($row);
    expect(MineItemStatistic::query()->sole()->item->is($item))->toBeTrue()
        ->and(fn () => MineItemStatistic::query()->create($row))->toThrow(QueryException::class);

    $item->delete();
    expect(MineItemStatistic::query()->count())->toBe(0);
});

it('keeps one row per profession, level and hour', function () {
    $row = ['profession' => Profession::Mining, 'level' => 3, 'hour' => '2026-12-29 10:00:00', 'experience' => 1.55];
    ProgressionStatistic::query()->create($row);

    expect(ProgressionStatistic::query()->sole()->experience)->toBe('1.55')
        ->and(fn () => ProgressionStatistic::query()->create($row))->toThrow(QueryException::class);
});

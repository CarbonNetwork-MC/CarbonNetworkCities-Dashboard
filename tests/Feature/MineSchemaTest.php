<?php

use App\Models\Item;
use App\Models\Mine;
use App\Models\MineOre;
use Database\Seeders\MiningSeeder;
use Illuminate\Database\QueryException;

it('gives every mine a unique name', function () {
    $mine = ['name' => 'city-park', 'world' => 'netherlands', 'min_x' => -5, 'min_y' => 60, 'min_z' => -5, 'max_x' => 5, 'max_y' => 70, 'max_z' => 5];
    Mine::query()->create($mine);

    expect(Mine::query()->sole()->min_x)->toBe(-5)
        ->and(Mine::query()->sole()->blocks)->toBe('100%stone')
        ->and(fn () => Mine::query()->create($mine))->toThrow(QueryException::class);
});

it('seeds an ore with an existing item for every block', function () {
    $this->seed(MiningSeeder::class);

    expect(MineOre::query()->count())->toBe(18)
        ->and(Item::query()->count())->toBe(14)
        ->and(MineOre::query()->where('block_material', 'DEEPSLATE_IRON_ORE')->sole()->item->material)->toBe('RAW_IRON');
});

it('keeps a changed balance when seeding again', function () {
    $this->seed(MiningSeeder::class);
    MineOre::query()->where('block_material', 'COAL_ORE')->update(['experience' => 99]);
    MineOre::query()->where('block_material', 'STONE')->delete();

    $this->seed(MiningSeeder::class);

    expect(MineOre::query()->count())->toBe(17)
        ->and(MineOre::query()->where('block_material', 'COAL_ORE')->sole()->experience)->toBe(99);
});

it('keeps an item that an ore still drops', function () {
    $this->seed(MiningSeeder::class);

    expect(fn () => MineOre::query()->firstOrFail()->item->delete())->toThrow(QueryException::class);
});

it('stores item data that Cities can read and repairs older rows', function () {
    $this->seed(MiningSeeder::class);
    expect(Item::query()->whereRelation('category', 'internal_key', 'resources')->toBase()->distinct()->pluck('data')->all())->toBe(['{}']);

    Item::query()->where('internal_id', 'carbonnetwork:coal')->toBase()->update(['data' => '[]']);
    Item::query()->where('internal_id', 'carbonnetwork:diamond')->toBase()->update(['data' => '"{}"']);
    $this->seed(MiningSeeder::class);

    expect(Item::query()->whereRelation('category', 'internal_key', 'resources')->toBase()->distinct()->pluck('data')->all())->toBe(['{}']);
});

it('seeds a pickaxe reward for four levels', function () {
    $this->seed(MiningSeeder::class);

    $tools = Item::query()->whereRelation('category', 'internal_key', 'tools')->orderBy('id')->get()->pluck('data.tool');
    expect($tools->pluck('required_level')->all())->toBe([1, 5, 12, 20])
        ->and($tools->pluck('speed')->all())->toBe([4, 5, 6, 7])
        ->and($tools->every(fn (array $tool) => $tool['profession'] === 'mining' && $tool['level_reward']))->toBeTrue();
});

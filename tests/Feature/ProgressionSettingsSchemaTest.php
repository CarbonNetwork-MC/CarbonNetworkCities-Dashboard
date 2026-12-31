<?php

use App\Enums\Profession;
use App\Enums\ProgressionUpgrade;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\ProgressionSetting;
use App\Models\ProgressionUpgradeSetting;
use Database\Seeders\MiningSeeder;
use Database\Seeders\ProgressionSettingsSeeder;
use Illuminate\Database\QueryException;

it('seeds the first settings with the gems that exist', function () {
    $this->seed([MiningSeeder::class, ProgressionSettingsSeeder::class]);

    $settings = ProgressionSetting::query()->sole();
    expect($settings->available_professions->all())->toBe([Profession::Mining])
        ->and($settings->daily_bonus_multiplier)->toBe(1.5)
        ->and($settings->depleted_block)->toBe('BEDROCK')
        ->and(ProgressionUpgradeSetting::query()->orderBy('id')->pluck('upgrade')->all())->toBe(ProgressionUpgrade::cases())
        ->and(LevelPrefix::query()->orderBy('level')->pluck('prefix')->last())->toBe('Master Miner')
        ->and(GemItem::query()->sole()->item->internal_id)->toBe('carbonnetwork:emerald')
        ->and(fn () => Item::query()->where('internal_id', 'carbonnetwork:emerald')->sole()->delete())->toThrow(QueryException::class);
});

it('keeps what staff changed and only adds missing upgrades', function () {
    $this->seed([MiningSeeder::class, ProgressionSettingsSeeder::class]);
    ProgressionSetting::query()->sole()->update(['maximum_level' => 30]);
    ProgressionUpgradeSetting::query()->where('upgrade', 'apprentice')->update(['required_level' => 7]);
    ProgressionUpgradeSetting::query()->where('upgrade', 'rich_vein')->delete();
    LevelPrefix::query()->where('level', 4)->delete();
    GemItem::query()->delete();

    $this->seed(ProgressionSettingsSeeder::class);

    expect(ProgressionSetting::query()->sole()->maximum_level)->toBe(30)
        ->and(ProgressionUpgradeSetting::query()->where('upgrade', 'apprentice')->sole()->required_level)->toBe(7)
        ->and(ProgressionUpgradeSetting::query()->count())->toBe(6)
        ->and(LevelPrefix::query()->count())->toBe(5)
        ->and(GemItem::query()->exists())->toBeFalse();
});

it('counts the points that a rank cost', function () {
    $this->seed(ProgressionSettingsSeeder::class);
    $upgrade = ProgressionUpgradeSetting::query()->where('upgrade', 'quick_hands')->sole();

    expect($upgrade->spentPoints(0))->toBe(0)
        ->and($upgrade->spentPoints(3))->toBe(4)
        ->and($upgrade->spentPoints(9))->toBe(9);
});

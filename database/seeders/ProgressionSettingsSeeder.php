<?php

namespace Database\Seeders;

use App\Enums\Profession;
use App\Enums\ProgressionUpgrade;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\ProgressionSetting;
use App\Models\ProgressionUpgradeSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Adds the first rules of professions and mines. Later runs only add upgrades that are new in Cities. */
class ProgressionSettingsSeeder extends Seeder
{
    private const array SETTINGS = [
        'available_professions' => [Profession::Mining],
        'maximum_level' => 25,
        'experience_factor' => 350,
        'daily_bonus_minutes' => 30,
        'daily_bonus_multiplier' => 1.5,
        'points_per_level' => 1,
        'double_points_from_level' => 10,
        'switch_price_base' => 1000,
        'switch_price_per_level' => 400,
        'reset_price_per_point' => 100,
        'ore_respawn_seconds' => 10,
        'depleted_block' => 'BEDROCK',
        'mine_reset_minutes' => 30,
    ];

    /** Required level, costs per rank and the percentage that every rank adds. */
    private const array UPGRADES = [
        ProgressionUpgrade::QuickHands->value => [2, [1, 1, 2, 2, 3], 3],
        ProgressionUpgrade::Apprentice->value => [2, [1, 1, 2, 2, 3], 3],
        ProgressionUpgrade::DoubleDrop->value => [5, [1, 2, 2, 3, 3], 2],
        ProgressionUpgrade::Prospector->value => [10, [1, 2, 2, 3, 3], 3],
        ProgressionUpgrade::GemFinder->value => [15, [2, 2, 3, 3], 0.5],
        ProgressionUpgrade::RichVein->value => [22, [8], 3],
    ];

    private const array MINING_PREFIXES = [
        4 => 'Novice Miner',
        8 => 'Apprentice Miner',
        14 => 'Skilled Miner',
        19 => 'Expert Miner',
        23 => 'Veteran Miner',
        25 => 'Master Miner',
    ];

    /** Sapphire and ruby are added to the catalog by hand. */
    private const array GEMS = ['emerald', 'sapphire', 'ruby'];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::UPGRADES as $upgrade => [$level, $costs, $effect]) {
                ProgressionUpgradeSetting::query()->firstOrCreate(
                    ['upgrade' => $upgrade],
                    ['required_level' => $level, 'costs' => $costs, 'effect_per_rank' => $effect]
                );
            }

            // Staff can remove prefixes and gems, so these only come with the first settings.
            if (ProgressionSetting::query()->whereKey(ProgressionSetting::ID)->exists()) {
                return;
            }

            $settings = new ProgressionSetting(self::SETTINGS);
            $settings->id = ProgressionSetting::ID;
            $settings->save();
            foreach (self::MINING_PREFIXES as $level => $prefix) {
                LevelPrefix::query()->create(['profession' => Profession::Mining, 'level' => $level, 'prefix' => $prefix]);
            }
            foreach (self::GEMS as $key) {
                $item = Item::query()->where('internal_id', "carbonnetwork:{$key}")->first();
                if ($item !== null) {
                    GemItem::query()->create(['item_id' => $item->getKey()]);
                }
            }
        });
    }
}

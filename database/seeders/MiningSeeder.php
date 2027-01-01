<?php

namespace Database\Seeders;

use App\Enums\Profession;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\MineOre;
use Illuminate\Database\Seeder;
use stdClass;

/** Adds the mining resources, the pickaxes and a starting balance. It adds no ores when there already are some. */
class MiningSeeder extends Seeder
{
    /** Resource, display name, material, ore blocks, experience and required level. */
    private const array RESOURCES = [
        ['cobblestone', '<gray>Cobblestone', 'COBBLESTONE', ['STONE'], 1, 1],
        ['cobbled_deepslate', '<dark_gray>Cobbled Deepslate', 'COBBLED_DEEPSLATE', ['DEEPSLATE'], 1, 1],
        ['coal', '<gray>Coal', 'COAL', ['COAL_ORE', 'DEEPSLATE_COAL_ORE'], 5, 1],
        ['raw_copper', '<gold>Raw Copper', 'RAW_COPPER', ['COPPER_ORE', 'DEEPSLATE_COPPER_ORE'], 6, 1],
        ['raw_iron', '<white>Raw Iron', 'RAW_IRON', ['IRON_ORE', 'DEEPSLATE_IRON_ORE'], 10, 3],
        ['lapis_lazuli', '<blue>Lapis Lazuli', 'LAPIS_LAZULI', ['LAPIS_ORE', 'DEEPSLATE_LAPIS_ORE'], 12, 6],
        ['redstone', '<red>Redstone', 'REDSTONE', ['REDSTONE_ORE', 'DEEPSLATE_REDSTONE_ORE'], 12, 6],
        ['raw_gold', '<yellow>Raw Gold', 'RAW_GOLD', ['GOLD_ORE', 'DEEPSLATE_GOLD_ORE'], 15, 9],
        ['emerald', '<green>Emerald', 'EMERALD', ['EMERALD_ORE', 'DEEPSLATE_EMERALD_ORE'], 25, 15],
        ['diamond', '<aqua>Diamond', 'DIAMOND', ['DIAMOND_ORE', 'DEEPSLATE_DIAMOND_ORE'], 30, 18],
    ];

    /** Key, display name, material, required level and speed. Players receive these when they reach the level. */
    private const array PICKAXES = [
        ['stone_pickaxe', '<gray>Stone Pickaxe', 'STONE_PICKAXE', 1, 4],
        ['iron_pickaxe', '<white>Iron Pickaxe', 'IRON_PICKAXE', 5, 5],
        ['golden_pickaxe', '<yellow>Golden Pickaxe', 'GOLDEN_PICKAXE', 12, 6],
        ['diamond_pickaxe', '<aqua>Diamond Pickaxe', 'DIAMOND_PICKAXE', 20, 7],
    ];

    public function run(): void
    {
        // Staff can remove an ore, so it must not come back.
        $addsOres = ! MineOre::query()->exists();
        $category = ItemCategory::query()->firstOrCreate(
            ['internal_key' => 'resources'],
            ['display_name' => 'Resources', 'icon_material' => 'RAW_IRON']
        );

        foreach (self::RESOURCES as [$key, $name, $material, $blocks, $experience, $level]) {
            $item = Item::query()->firstOrCreate(
                ['internal_id' => "carbonnetwork:{$key}"],
                [
                    'definition_version' => 1,
                    'enabled' => true,
                    'category_id' => $category->getKey(),
                    'display_name' => $name,
                    'material' => $material,
                    'data' => new stdClass,
                ]
            );
            // Cities only reads a JSON object, and earlier versions of this seeder stored something else.
            if (! str_starts_with((string) $item->getRawOriginal('data'), '{')) {
                Item::query()->whereKey($item->getKey())->toBase()->update(['data' => '{}']);
            }

            foreach ($addsOres ? $blocks : [] as $block) {
                MineOre::query()->create([
                    'block_material' => $block,
                    'item_id' => $item->getKey(),
                    'experience' => $experience,
                    'required_level' => $level,
                ]);
            }
        }

        $this->addPickaxes();
    }

    private function addPickaxes(): void
    {
        $category = ItemCategory::query()->firstOrCreate(
            ['internal_key' => 'tools'],
            ['display_name' => 'Tools', 'icon_material' => 'IRON_PICKAXE']
        );

        foreach (self::PICKAXES as [$key, $name, $material, $level, $speed]) {
            Item::query()->firstOrCreate(
                ['internal_id' => "carbonnetwork:{$key}"],
                [
                    'definition_version' => 1,
                    'enabled' => true,
                    'category_id' => $category->getKey(),
                    'display_name' => $name,
                    'material' => $material,
                    'data' => [
                        'lore' => ["<gray>Requires Mining level <yellow>{$level}"],
                        'tool' => [
                            'profession' => Profession::Mining->value,
                            'required_level' => $level,
                            'speed' => $speed,
                            'level_reward' => true,
                        ],
                    ],
                ]
            );
        }
    }
}

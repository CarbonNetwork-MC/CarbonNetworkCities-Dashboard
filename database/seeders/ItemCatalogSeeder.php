<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ItemCategory;
use Illuminate\Database\Seeder;

/** Adds the standard items. Items and categories that already exist are kept, because staff can change them on the Dashboard. */
class ItemCatalogSeeder extends Seeder
{
    /** The euro notes and coins, in cents. */
    public const EURO_CENTS = [50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 2, 1];

    public function run(): void
    {
        $utilityCategory = ItemCategory::query()->firstOrCreate(
            ['internal_key' => 'utility'],
            ['display_name' => 'Utility', 'icon_material' => 'PAPER']
        );
        $foodCategory = ItemCategory::query()->firstOrCreate(
            ['internal_key' => 'food'],
            ['display_name' => 'Food', 'icon_material' => 'COOKED_BEEF']
        );

        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:credit_card'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $utilityCategory->getKey(),
                'display_name' => '<yellow>Credit Card',
                'material' => 'PAPER',
                'data' => [
                    'account_reference' => 'personal_bank_account_id',
                    'item_model' => 'carbonnetwork:credit_card',
                ],
            ]
        );
        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:company_card'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $utilityCategory->getKey(),
                'display_name' => '<aqua>Company Card',
                'material' => 'PAPER',
                'data' => [
                    'account_reference' => 'company_id',
                    'item_model' => 'carbonnetwork:company_card',
                ],
            ]
        );
        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:coc_card'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $utilityCategory->getKey(),
                'display_name' => '<gold>CoC Card',
                'material' => 'PAPER',
                'data' => [
                    'item_model' => 'carbonnetwork:coc_card',
                ],
            ]
        );
        $this->seedCash();
        $spoiledFood = Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:spoiled_food'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $foodCategory->getKey(),
                'display_name' => '<red><bold>Spoiled Food',
                'material' => 'ROTTEN_FLESH',
                'data' => [
                    'lore' => ['<red>This food has spoiled.'],
                ],
            ]
        );
        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:starter_food'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $foodCategory->getKey(),
                'display_name' => '<green>Starter Food',
                'material' => 'COOKED_BEEF',
                'data' => [
                    'food' => [
                        'shelf_life_seconds' => 86400,
                        'normal_decay_rate' => 1.0,
                        'refrigerated_decay_rate' => 0.25,
                        'frozen_decay_rate' => 0.05,
                        'spoiled_item_definition_id' => $spoiledFood->getKey(),
                    ],
                ],
            ]
        );
        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:test_food'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $foodCategory->getKey(),
                'display_name' => '<green>Test Food',
                'material' => 'GOLDEN_APPLE',
                'data' => [
                    'food' => [
                        'shelf_life_seconds' => 30,
                        'normal_decay_rate' => 1.0,
                        'refrigerated_decay_rate' => 0.25,
                        'frozen_decay_rate' => 0.05,
                        'spoiled_item_definition_id' => $spoiledFood->getKey(),
                    ],
                ],
            ]
        );
        Item::query()->firstOrCreate(
            ['internal_id' => 'carbonnetwork:schrikhek'],
            [
                'definition_version' => 1,
                'enabled' => true,
                'category_id' => $utilityCategory->getKey(),
                'display_name' => '<yellow>Schrikhek',
                'material' => 'PAPER',
                'data' => [
                    'item_model' => 'carbonnetwork:schrikhek',
                    'placement' => ['area' => 'street', 'width' => 3, 'height' => 1.1],
                ],
            ]
        );
    }

    /** The plugin reads the value from `data`, so the name and material can change freely. */
    private function seedCash(): void
    {
        $category = ItemCategory::query()->firstOrCreate(
            ['internal_key' => 'cash'],
            ['display_name' => 'Cash', 'icon_material' => 'EMERALD']
        );

        foreach (self::EURO_CENTS as $cents) {
            $isNote = $cents >= 500;

            Item::query()->firstOrCreate(
                ['internal_id' => "carbonnetwork:cash_eur_{$cents}"],
                [
                    'definition_version' => 1,
                    'enabled' => true,
                    'category_id' => $category->getKey(),
                    'display_name' => ($isNote ? '<green>€' : '<gold>€').number_format($cents / 100, $cents % 100 === 0 ? 0 : 2),
                    'material' => 'EMERALD',
                    'data' => [
                        'cash' => ['currency' => 'EUR', 'cents' => $cents],
                    ],
                ]
            );
        }
    }
}

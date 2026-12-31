<?php

namespace Database\Seeders;

use App\Models\Item;
use App\Models\ResourcePrice;
use Illuminate\Database\Seeder;

/** Adds the first prices of the resources that are in the catalog. It does nothing when there already are prices. */
class ResourcePriceSeeder extends Seeder
{
    /** Cents for one item: about 10 per experience that mining it gives. */
    private const array PRICES = [
        'cobblestone' => 10,
        'cobbled_deepslate' => 10,
        'coal' => 50,
        'raw_copper' => 60,
        'raw_iron' => 100,
        'lapis_lazuli' => 120,
        'redstone' => 120,
        'raw_gold' => 150,
        'emerald' => 250,
        'diamond' => 300,
        // These are added to the catalog by hand.
        'sapphire' => 500,
        'ruby' => 500,
    ];

    public function run(): void
    {
        // Staff can remove a price, so it must not come back.
        if (ResourcePrice::query()->exists()) {
            return;
        }

        foreach (self::PRICES as $key => $cents) {
            $item = Item::query()->where('internal_id', "carbonnetwork:{$key}")->first();
            if ($item === null) {
                continue;
            }

            ResourcePrice::query()->create(['item_id' => $item->getKey(), 'price_cents' => $cents]);
        }
    }
}

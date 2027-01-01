<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** The materials of Minecraft that can be an item. scripts/update-materials.ps1 writes the lists. */
class Materials
{
    /** @return list<string> */
    public static function all(): array
    {
        return once(fn (): array => array_values(File::json(resource_path('data/materials.json'))));
    }

    /** @return list<string> the materials that are a block as well */
    public static function blocks(): array
    {
        return once(fn (): array => array_values(File::json(resource_path('data/blocks.json'))));
    }

    /** Returns the name as Minecraft writes it, such as `COOKED_BEEF` for "cooked beef". */
    public static function normalize(string $material): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '_', trim($material)));
    }

    /** Returns the name for people, such as "Coal Ore" for `COAL_ORE`. */
    public static function label(string $material): string
    {
        return ucwords(mb_strtolower(str_replace('_', ' ', $material)));
    }
}

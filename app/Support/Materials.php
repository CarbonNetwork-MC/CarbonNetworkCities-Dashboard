<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

/** The materials of Minecraft that can be an item. scripts/update-materials.ps1 writes the list. */
class Materials
{
    /** @return list<string> */
    public static function all(): array
    {
        return once(fn (): array => array_values(File::json(resource_path('data/materials.json'))));
    }

    /** Returns the name as Minecraft writes it, such as `COOKED_BEEF` for "cooked beef". */
    public static function normalize(string $material): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/', '_', trim($material)));
    }
}

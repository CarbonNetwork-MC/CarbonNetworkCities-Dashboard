<?php

namespace Database\Seeders;

use App\Models\ChatColor;
use App\Models\LevelColor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Adds the first colors of the Cities level. Does nothing once there are any, so changes by staff stay. */
class LevelColorSeeder extends Seeder
{
    /** The name of the color from each level on. */
    private const array COLORS = [
        0 => 'gray',
        1 => 'white',
        5 => 'yellow',
        10 => 'green',
        15 => 'dark_green',
        20 => 'aqua',
        25 => 'dark_aqua',
        30 => 'blue',
        35 => 'dark_blue',
        40 => 'light_purple',
        45 => 'dark_purple',
        50 => 'gold',
        55 => 'red',
        60 => 'dark_red',
    ];

    public function run(): void
    {
        if (LevelColor::query()->exists()) {
            return;
        }

        $this->call(ChatColorsSeeder::class);
        DB::transaction(function (): void {
            foreach (self::COLORS as $level => $name) {
                LevelColor::query()->create([
                    'level' => $level,
                    'color_id' => ChatColor::query()->where('name', $name)->valueOrFail('id'),
                ]);
            }
        });
    }
}

<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;

/** The rules of professions and mines that have one value. There is one row. */
#[Fillable([
    'available_professions',
    'maximum_level',
    'experience_factor',
    'daily_bonus_minutes',
    'daily_bonus_multiplier',
    'points_per_level',
    'double_points_from_level',
    'switch_price_base',
    'switch_price_per_level',
    'reset_price_per_point',
    'ore_respawn_seconds',
    'depleted_block',
    'mine_reset_minutes',
])]
class ProgressionSetting extends Model
{
    public const int ID = 1;

    public $incrementing = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'available_professions' => AsEnumCollection::of(Profession::class),
            'maximum_level' => 'integer',
            'experience_factor' => 'integer',
            'daily_bonus_minutes' => 'integer',
            'daily_bonus_multiplier' => 'float',
            'points_per_level' => 'integer',
            'double_points_from_level' => 'integer',
            'switch_price_base' => 'integer',
            'switch_price_per_level' => 'integer',
            'reset_price_per_point' => 'integer',
            'ore_respawn_seconds' => 'integer',
            'mine_reset_minutes' => 'integer',
        ];
    }
}

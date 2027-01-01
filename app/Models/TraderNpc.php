<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An NPC that buys resources from players. Every one of them pays the same prices. */
#[Fillable([
    'display_name',
    'world',
    'x',
    'y',
    'z',
    'yaw',
    'skin_value',
    'skin_signature',
])]
class TraderNpc extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'z' => 'float',
            'yaw' => 'float',
        ];
    }
}

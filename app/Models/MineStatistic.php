<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** The use of one mine during one hour in UTC. */
#[Fillable([
    'mine_name',
    'hour',
    'player_seconds',
    'peak_players',
    'blocks',
    'ores',
    'checked_blocks',
    'empty_blocks',
])]
class MineStatistic extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'hour' => 'datetime',
            'player_seconds' => 'integer',
            'peak_players' => 'integer',
            'blocks' => 'integer',
            'ores' => 'integer',
            'checked_blocks' => 'integer',
            'empty_blocks' => 'integer',
        ];
    }
}

<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** What all players of one level gathered together during one hour in UTC. */
#[Fillable([
    'profession',
    'level',
    'hour',
    'player_seconds',
    'blocks',
    'experience',
])]
class ProgressionStatistic extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'profession' => Profession::class,
            'level' => 'integer',
            'hour' => 'datetime',
            'player_seconds' => 'integer',
            'blocks' => 'integer',
            'experience' => 'decimal:2',
        ];
    }
}

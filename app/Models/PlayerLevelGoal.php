<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Something that gave a player EXP for the Cities level. Cities adds these. */
#[Fillable([
    'player_uuid',
    'goal',
    'experience',
])]
class PlayerLevelGoal extends Model
{
    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'experience' => 'integer',
        ];
    }
}

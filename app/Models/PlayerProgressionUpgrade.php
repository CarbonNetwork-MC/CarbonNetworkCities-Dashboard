<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The bought rank of one upgrade of a player. Cities defines which upgrades exist. */
#[Fillable([
    'player_uuid',
    'profession',
    'upgrade',
    'rank',
])]
class PlayerProgressionUpgrade extends Model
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
            'profession' => Profession::class,
            'rank' => 'integer',
        ];
    }
}

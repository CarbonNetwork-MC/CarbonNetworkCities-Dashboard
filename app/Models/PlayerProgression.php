<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The experience of one player in one profession. */
#[Fillable([
    'player_uuid',
    'profession',
    'experience',
])]
class PlayerProgression extends Model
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
            'experience' => 'decimal:2',
        ];
    }
}

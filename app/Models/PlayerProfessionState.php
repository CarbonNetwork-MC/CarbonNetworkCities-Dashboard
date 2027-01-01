<?php

namespace App\Models;

use App\Enums\Profession;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The active profession and daily bonus of one player. A player who never chose a profession may have no row.
 *
 * @property Profession|null $active_profession
 */
#[Fillable([
    'player_uuid',
    'active_profession',
    'daily_bonus_date',
    'daily_bonus_started_at',
])]
class PlayerProfessionState extends Model
{
    protected $primaryKey = 'player_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active_profession' => Profession::class,
            'daily_bonus_date' => 'immutable_date',
            'daily_bonus_started_at' => 'immutable_datetime',
        ];
    }
}

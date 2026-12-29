<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An active link between a player and a Dashboard user. */
#[Fillable([
    'player_uuid',
    'user_uuid',
])]
class AccountLink extends Model
{
    protected $primaryKey = 'player_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_uuid', 'uuid');
    }
}

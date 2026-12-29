<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['item_id', 'quantity', 'player_uuid', 'given_by_player_uuid'])]
class GivenItem extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return BelongsTo<Player, $this> */
    public function giver(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'given_by_player_uuid', 'uuid');
    }
}

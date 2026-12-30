<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'player_uuid',
    'prefix',
    'selected',
])]
class PlayerPrefix extends Model
{
    protected function casts(): array
    {
        return ['selected' => 'boolean'];
    }

    /**
     * Returns the columns that the audit log shows, the same ones as in Cities.
     *
     * @return array<string, mixed>
     */
    public function auditValues(): array
    {
        return $this->only(['id', 'player_uuid', 'prefix', 'selected']);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }
}

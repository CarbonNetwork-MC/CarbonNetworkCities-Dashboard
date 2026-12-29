<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A code from /account link in Minecraft. Only its hash is stored. */
#[Fillable([
    'player_uuid',
    'code_hash',
    'expires_at',
])]
class AccountLinkCode extends Model
{
    protected $primaryKey = 'player_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    /** Cities calculates the same hash. Keep both the same. */
    public static function hash(string $code): string
    {
        return hash('sha256', Str::upper((string) preg_replace('/[\s-]+/', '', $code)));
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }
}

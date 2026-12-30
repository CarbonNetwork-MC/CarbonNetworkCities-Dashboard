<?php

namespace App\Models;

use App\Enums\AuditSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** One change by staff. Rows are only added. */
#[Fillable([
    'source', 'actor_player_uuid', 'actor_user_uuid', 'action', 'subject_type', 'subject', 'player_uuid', 'before', 'after',
])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        $refuse = fn (): never => throw new LogicException('Audit logs cannot be changed or deleted.');
        static::updating($refuse);
        static::deleting($refuse);
    }

    protected function casts(): array
    {
        return [
            'source' => AuditSource::class,
            'before' => 'array',
            'after' => 'array',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function actorPlayer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'actor_player_uuid', 'uuid');
    }

    /** @return BelongsTo<User, $this> */
    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_uuid', 'uuid');
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }
}

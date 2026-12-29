<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The saved settings of one player. A player who never changed a setting has no row. */
#[Fillable([
    'player_uuid',
    'show_staff_tag',
])]
class PlayerSetting extends Model
{
    protected $primaryKey = 'player_uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $attributes = [
        'show_staff_tag' => true,
    ];

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'show_staff_tag' => 'boolean',
        ];
    }
}

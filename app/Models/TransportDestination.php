<?php

namespace App\Models;

use App\Enums\TransportType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'display_name',
    'type',
    'teleport_point_id',
    'color',
    'icon_material',
    'interval_minutes',
    'first_minute',
    'price_cents',
])]
class TransportDestination extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TransportType::class,
            'interval_minutes' => 'integer',
            'first_minute' => 'integer',
            'price_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<TeleportPoint, $this> */
    public function teleportPoint(): BelongsTo
    {
        return $this->belongsTo(TeleportPoint::class);
    }

    /** @return HasMany<BoardingArea, $this> */
    public function boardingAreas(): HasMany
    {
        return $this->hasMany(BoardingArea::class);
    }
}

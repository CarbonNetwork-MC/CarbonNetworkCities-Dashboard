<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'item_id',
    'item_data',
    'world',
    'x',
    'y',
    'z',
    'yaw',
    'width',
    'height',
    'plot_id',
    'placed_by_player_uuid',
])]
class PlacedItem extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $primaryKey = 'uuid';

    protected function casts(): array
    {
        return [
            'x' => 'integer',
            'y' => 'float',
            'z' => 'integer',
            'yaw' => 'float',
            'width' => 'integer',
            'height' => 'float',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<Plot, $this> */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function placer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'placed_by_player_uuid', 'uuid');
    }
}

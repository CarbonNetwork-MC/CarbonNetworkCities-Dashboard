<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The number of one item that came out of one mine during one hour in UTC. */
#[Fillable([
    'mine_name',
    'hour',
    'item_id',
    'amount',
])]
class MineItemStatistic extends Model
{
    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'hour' => 'datetime',
            'amount' => 'integer',
        ];
    }
}

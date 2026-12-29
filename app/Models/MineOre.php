<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A block that can be mined in every mine, with its reward and requirements. */
#[Fillable([
    'block_material',
    'item_id',
    'experience',
    'required_level',
])]
class MineOre extends Model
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
            'experience' => 'integer',
            'required_level' => 'integer',
        ];
    }
}

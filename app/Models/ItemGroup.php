<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** A list to add many products to a company at once. */
#[Fillable(['name'])]
class ItemGroup extends Model
{
    /**
     * The pivot has `base_price` and `is_sellable`.
     *
     * @return BelongsToMany<Item, $this>
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'item_group_items')
            ->withPivot(['base_price', 'is_sellable'])
            ->withTimestamps();
    }
}

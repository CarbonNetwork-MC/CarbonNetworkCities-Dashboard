<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An item that a company sells. Staff choose the item and `base_price`, and the company its own `price`.
 *
 * @property string $base_price
 * @property string $price
 */
#[Fillable([
    'company_id',
    'item_id',
    'base_price',
    'price',
    'is_sellable',
    'stock',
    'max_per_order',
    'preferred_stock',
    'warning_stock',
    'critical_stock',
])]
class CompanyProduct extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'price' => 'decimal:2',
            'is_sellable' => 'boolean',
            'stock' => 'integer',
            'max_per_order' => 'integer',
            'preferred_stock' => 'integer',
            'warning_stock' => 'integer',
            'critical_stock' => 'integer',
        ];
    }

    /** Returns 'critical', 'low' or 'ok'. A limit of zero only counts when there is nothing left. */
    public function stockLevel(): string
    {
        return match (true) {
            $this->stock <= $this->critical_stock => 'critical',
            $this->stock <= $this->warning_stock => 'low',
            default => 'ok',
        };
    }

    /** Staff can turn off the product for this company, or the item for everyone. */
    public function canBeSold(): bool
    {
        return $this->is_sellable && $this->item->enabled;
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}

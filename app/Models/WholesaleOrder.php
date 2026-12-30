<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a company orders at one wholesaler.
 *
 * @property string $total
 */
#[Fillable([
    'wholesaler_company_id',
    'buyer_company_id',
    'ordered_by_player_uuid',
    'total',
    'request_id',
    'ready_at',
    'ready_by_player_uuid',
    'delivered_at',
    'delivered_by_player_uuid',
    'collected_by_player_uuid',
    'cancelled_at',
    'cancelled_by_player_uuid',
])]
class WholesaleOrder extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'ready_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * Finds the orders that are not handed over or cancelled.
     *
     * @param  Builder<WholesaleOrder>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('delivered_at')->whereNull('cancelled_at');
    }

    /** Returns 'placed', 'ready', 'delivered' or 'cancelled'. */
    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->delivered_at !== null => 'delivered',
            $this->ready_at !== null => 'ready',
            default => 'placed',
        };
    }

    /** @return BelongsTo<Company, $this> */
    public function wholesaler(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'wholesaler_company_id');
    }

    /** @return BelongsTo<Company, $this> */
    public function buyer(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'buyer_company_id');
    }

    /** @return BelongsTo<Player, $this> */
    public function orderedBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'ordered_by_player_uuid', 'uuid');
    }

    /** @return BelongsTo<Player, $this> */
    public function collectedBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'collected_by_player_uuid', 'uuid');
    }

    /** @return HasMany<WholesaleOrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(WholesaleOrderItem::class);
    }
}

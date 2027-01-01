<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * What a company orders at one wholesaler.
 *
 * @property string $total what the items cost
 * @property Carbon|null $arrives_at when the receiver can hand it over; null without a receiver or before it is shipped
 * @property string $delivery_fee what the receiver gets; zero without a receiver
 */
#[Fillable([
    'wholesaler_company_id',
    'buyer_company_id',
    'receiver_company_id',
    'ordered_by_player_uuid',
    'total',
    'delivery_fee',
    'request_id',
    'ready_at',
    'ready_by_player_uuid',
    'shipped_at',
    'shipped_by_player_uuid',
    'arrives_at',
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
            'delivery_fee' => 'decimal:2',
            'ready_at' => 'datetime',
            'shipped_at' => 'datetime',
            'arrives_at' => 'datetime',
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

    /**
     * Finds the orders that a company prepares as the wholesaler, or receives for another company.
     *
     * @param  Builder<WholesaleOrder>  $query
     */
    #[Scope]
    protected function handledBy(Builder $query, Company $company): void
    {
        $query->where(fn (Builder $query) => $query->where('wholesaler_company_id', $company->id)
            ->orWhere('receiver_company_id', $company->id));
    }

    /** What the buyer pays. */
    public function paid(): string
    {
        return Money::fromCents(Money::toCents($this->total) + Money::toCents($this->delivery_fee));
    }

    /**
     * Returns 'placed', 'ready', 'shipped', 'arrived', 'delivered' or 'cancelled'. An order is either ready at the
     * wholesaler, or shipped to a receiver. It arrives by itself when the time has passed.
     */
    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->delivered_at !== null => 'delivered',
            $this->arrives_at !== null => $this->arrives_at->isFuture() ? 'shipped' : 'arrived',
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

    /**
     * The wholesaler in the country of the buyer that hands over the order. Null when the buyer collects it abroad.
     *
     * @return BelongsTo<Company, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'receiver_company_id');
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

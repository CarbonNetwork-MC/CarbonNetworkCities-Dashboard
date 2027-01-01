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
 * @property string|null $shop_delivery_fee what bringing the order to a plot of the buyer costs; null when the buyer collects it
 * @property Carbon|null $taken_at when the driver left with the order
 */
#[Fillable([
    'wholesaler_company_id',
    'buyer_company_id',
    'receiver_company_id',
    'ordered_by_player_uuid',
    'total',
    'delivery_fee',
    'shop_delivery_fee',
    'plot_id',
    'request_id',
    'ready_at',
    'ready_by_player_uuid',
    'shipped_at',
    'shipped_by_player_uuid',
    'arrives_at',
    'taken_at',
    'driver_player_uuid',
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
            'shop_delivery_fee' => 'decimal:2',
            'ready_at' => 'datetime',
            'shipped_at' => 'datetime',
            'arrives_at' => 'datetime',
            'taken_at' => 'datetime',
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
        return Money::fromCents(Money::toCents($this->total) + Money::toCents($this->delivery_fee) + Money::toCents($this->shop_delivery_fee ?? '0'));
    }

    /** What the order costs the buyer, or brings in for the wholesaler or the receiver. */
    public function amountFor(Company $company): string
    {
        $delivery = Money::toCents($this->shop_delivery_fee ?? '0');

        return match ($company->id) {
            $this->buyer_company_id => $this->paid(),
            $this->receiver_company_id => Money::fromCents(Money::toCents($this->delivery_fee) + $delivery),
            default => Money::fromCents(Money::toCents($this->total) + ($this->receiver_company_id === null ? $delivery : 0)),
        };
    }

    /** Whether the company that hands over the order brings it to a plot of the buyer. Otherwise the buyer collects it. */
    public function isBrought(): bool
    {
        return $this->shop_delivery_fee !== null;
    }

    /**
     * Returns 'placed', 'ready', 'shipped', 'arrived', 'driving', 'delivered' or 'cancelled'. An order is either ready at
     * the wholesaler, or shipped to a receiver. It arrives by itself when the time has passed. After that, someone can
     * drive to the buyer with it.
     */
    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->delivered_at !== null => 'delivered',
            $this->taken_at !== null => 'driving',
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

    /**
     * Where the order is brought to. Null when the buyer collects it, or when the plot does not exist anymore.
     *
     * @return BelongsTo<Plot, $this>
     */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'driver_player_uuid', 'uuid');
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

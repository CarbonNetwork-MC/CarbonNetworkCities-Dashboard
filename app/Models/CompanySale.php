<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $total
 */
#[Fillable([
    'company_id',
    'seller_player_uuid',
    'customer_player_uuid',
    'total',
    'request_id',
    'after_transaction_id',
    'company_bank_transaction_id',
    'paid_at',
    'cancelled_at',
])]
class CompanySale extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /** Returns 'open', 'paid' or 'cancelled'. */
    public function status(): string
    {
        return match (true) {
            $this->paid_at !== null => 'paid',
            $this->cancelled_at !== null => 'cancelled',
            default => 'open',
        };
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'seller_player_uuid', 'uuid');
    }

    /** @return BelongsTo<Player, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'customer_player_uuid', 'uuid');
    }

    /** @return BelongsTo<CompanyBankTransaction, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(CompanyBankTransaction::class, 'company_bank_transaction_id');
    }

    /** @return HasMany<CompanyEarning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(CompanyEarning::class);
    }

    /** @return HasMany<CompanySaleItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(CompanySaleItem::class);
    }
}

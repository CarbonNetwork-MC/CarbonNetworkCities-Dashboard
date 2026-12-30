<?php

namespace App\Models;

use App\Enums\BankTransactionType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $amount
 */
#[Fillable([
    'company_bank_account_id',
    'type',
    'amount',
    'balance_after',
    'idempotency_key',
    'player_uuid',
    'description',
    'data',
])]
class CompanyBankTransaction extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BankTransactionType::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'data' => 'array',
        ];
    }

    /** @return BelongsTo<CompanyBankAccount, $this> */
    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class);
    }

    /**
     * The sale that this payment is for. A payment pays for one sale at most.
     *
     * @return HasOne<CompanySale, $this>
     */
    public function sale(): HasOne
    {
        return $this->hasOne(CompanySale::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }
}

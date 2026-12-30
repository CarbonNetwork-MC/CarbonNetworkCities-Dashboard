<?php

namespace App\Models;

use App\Enums\BankAccountType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property BankAccountType $type
 * @property string|null $name
 * @property numeric-string $balance
 */
#[Fillable([
    'player_uuid',
    'type',
    'name',
    'currency',
    'balance',
    'opened_by_player_uuid',
])]
class PersonalBankAccount extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BankAccountType::class,
            'balance' => 'decimal:2',
        ];
    }

    /** An account without a name shows its type, like the ATM in Cities. */
    public function displayName(): string
    {
        return $this->name ?? __('dashboard.accounts.types.'.$this->type->value);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<BankTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }
}

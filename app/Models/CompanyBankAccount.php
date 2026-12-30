<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['company_id', 'name', 'currency', 'balance', 'opened_by_player_uuid'])]
class CompanyBankAccount extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    /** The same method as for a personal account. A company account always has a name. */
    public function displayName(): string
    {
        return $this->name;
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return HasMany<CompanyBankTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(CompanyBankTransaction::class);
    }
}

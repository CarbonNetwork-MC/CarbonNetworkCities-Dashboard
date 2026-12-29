<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['coc_number', 'name', 'owner_player_uuid', 'closed_at'])]
class Company extends Model
{
    protected function casts(): array
    {
        return [
            'closed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'owner_player_uuid', 'uuid');
    }

    /**
     * The `role` on the pivot is a value of CompanyRole.
     *
     * @return BelongsToMany<Player, $this>
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'company_employees', 'company_id', 'player_uuid', 'id', 'uuid')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return HasMany<Plot, $this> */
    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class, 'owner_company_id');
    }

    /** @return HasMany<CompanyBankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(CompanyBankAccount::class);
    }

    /** @return HasMany<CompanyHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(CompanyHistory::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'plot_id',
    'company_id',
    'company_bank_account_id',
    'world',
    'x',
    'y',
    'z',
    'is_active',
    'placed_by_player_uuid',
])]
class PinConsole extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x' => 'integer',
            'y' => 'integer',
            'z' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** Returns 'on', 'off' or 'other_plot', which means that the plot no longer belongs to the company. */
    public function state(): string
    {
        return match (true) {
            $this->plot->owner_company_id !== $this->company_id => 'other_plot',
            $this->is_active => 'on',
            default => 'off',
        };
    }

    /** @return BelongsTo<Plot, $this> */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<CompanyBankAccount, $this> */
    public function companyBankAccount(): BelongsTo
    {
        return $this->belongsTo(CompanyBankAccount::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function placedBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'placed_by_player_uuid', 'uuid');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['personal_bank_account_id', 'company_id', 'player_uuid', 'issued_by_player_uuid'])]
class BankCard extends Model
{
    public const UPDATED_AT = null;

    /** @return BelongsTo<PersonalBankAccount, $this> */
    public function personalBankAccount(): BelongsTo
    {
        return $this->belongsTo(PersonalBankAccount::class);
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }

    /** @return BelongsTo<Player, $this> */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'issued_by_player_uuid', 'uuid');
    }
}

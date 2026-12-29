<?php

namespace App\Models;

use App\Enums\CompanyAction;
use App\Enums\CompanyRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'action', 'player_uuid', 'role', 'actor_player_uuid'])]
class CompanyHistory extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'company_history';

    protected function casts(): array
    {
        return [
            'action' => CompanyAction::class,
            'role' => CompanyRole::class,
        ];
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
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'actor_player_uuid', 'uuid');
    }
}

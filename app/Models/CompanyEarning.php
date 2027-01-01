<?php

namespace App\Models;

use App\Enums\EarningKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What someone earned with a paid sale, or by bringing an order to a buyer. It is paid when it has a payout.
 *
 * @property string $amount
 * @property string $week_start the Monday as `2026-12-28`
 */
#[Fillable(['company_id', 'player_uuid', 'company_sale_id', 'wholesale_order_id', 'kind', 'amount', 'week_start', 'company_payout_id'])]
class CompanyEarning extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EarningKind::class,
            'amount' => 'decimal:2',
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
}

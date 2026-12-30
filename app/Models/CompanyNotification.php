<?php

namespace App\Models;

use App\Enums\CompanyNotificationKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something the owner and managers of a company should know. One of them marks it as read for all of them.
 *
 * @property CompanyNotificationKind $kind
 */
#[Fillable(['company_id', 'kind', 'item_id', 'wholesale_order_id', 'message', 'read_at', 'read_by_player_uuid', 'created_at'])]
class CompanyNotification extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CompanyNotificationKind::class,
            'read_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Item, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    /** @return BelongsTo<WholesaleOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(WholesaleOrder::class, 'wholesale_order_id');
    }

    /** @return BelongsTo<Player, $this> */
    public function readBy(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'read_by_player_uuid', 'uuid');
    }
}

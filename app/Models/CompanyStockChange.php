<?php

namespace App\Models;

use App\Enums\StockChangeReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['company_id', 'item_id', 'reason', 'quantity', 'stock_after', 'company_sale_id', 'wholesale_order_id', 'note', 'player_uuid'])]
class CompanyStockChange extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => StockChangeReason::class,
            'quantity' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    /** @return BelongsTo<Player, $this> */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'player_uuid', 'uuid');
    }
}

<?php

namespace App\Actions\Wholesale;

use App\Actions\Shop\Shop;
use App\Models\Player;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SaveDeliveryFee
{
    /**
     * Sets what a wholesaler asks for receiving an order from another country. Existing orders keep their amount.
     *
     * @param  string|null  $fee  at least zero, with at most two decimals; null to receive no orders
     *
     * @throws AuthorizationException when the player is not the owner or a manager, or it is no wholesaler
     */
    public function handle(Player $player, int $companyId, ?string $fee): void
    {
        DB::transaction(function () use ($player, $companyId, $fee): void {
            $company = Shop::lock($player, $companyId, managersOnly: true);
            throw_unless($company->isWholesaler(), AuthorizationException::class);
            $company->update(['delivery_fee' => $fee]);
        });
    }
}

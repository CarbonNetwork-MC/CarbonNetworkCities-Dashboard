<?php

namespace App\Actions\Wholesale;

use App\Actions\Shop\Shop;
use App\Models\Player;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SaveDeliveryFee
{
    /**
     * Sets what a wholesaler asks for an order from another country, and for bringing an order to the buyer. Existing orders
     * keep their amounts.
     *
     * @param  string|null  $fee  at least zero, with at most two decimals; null to receive no orders
     * @param  string|null  $shopFee  the same for bringing an order; null to bring none
     *
     * @throws AuthorizationException when the player is not the owner or a manager, or it is no wholesaler
     */
    public function handle(Player $player, int $companyId, ?string $fee, ?string $shopFee): void
    {
        DB::transaction(function () use ($player, $companyId, $fee, $shopFee): void {
            $company = Shop::lock($player, $companyId, managersOnly: true);
            throw_unless($company->isWholesaler(), AuthorizationException::class);
            $company->update(['delivery_fee' => $fee, 'shop_delivery_fee' => $shopFee]);
        });
    }
}

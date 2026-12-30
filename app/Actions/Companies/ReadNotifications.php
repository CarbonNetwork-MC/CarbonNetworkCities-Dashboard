<?php

namespace App\Actions\Companies;

use App\Actions\Shop\Shop;
use App\Models\Player;
use App\Support\CompanyNotifications;
use Illuminate\Support\Facades\DB;

class ReadNotifications
{
    /**
     * Marks one notification as read for the whole company, or all of them without an ID. Also deletes the ones that
     * were read a while ago.
     */
    public function handle(Player $player, int $companyId, ?int $notificationId = null): void
    {
        DB::transaction(function () use ($player, $companyId, $notificationId): void {
            $company = Shop::lock($player, $companyId, managersOnly: true);
            $company->notifications()->whereNull('read_at')
                ->when($notificationId !== null, fn ($query) => $query->whereKey($notificationId))
                ->update(['read_at' => now(), 'read_by_player_uuid' => $player->uuid]);
            // The row of a product stays, because without it the same low stock would be new again.
            $company->notifications()->whereNull('item_id')
                ->where('read_at', '<', now()->subDays(CompanyNotifications::DAYS_AFTER_READING))->delete();
        });
    }
}

<?php

namespace App\Support;

use App\Enums\CompanyNotificationKind;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\WholesaleOrder;

/** Adds notifications for the owner and managers of a company. Lock the company first. */
class CompanyNotifications
{
    /** How long a notification stays after someone marked it as read. */
    public const DAYS_AFTER_READING = 7;

    /** Keeps one notification per product. It is only new again when the stock gets worse. */
    public static function stock(CompanyProduct $product): void
    {
        $current = $product->company->notifications()->where('item_id', $product->item_id)->first();
        $kind = match (true) {
            $product->stock === 0 => CompanyNotificationKind::StockEmpty,
            $product->stockLevel() === 'critical' => CompanyNotificationKind::StockCritical,
            $product->stockLevel() === 'low' => CompanyNotificationKind::StockLow,
            default => null,
        };
        if ($kind === null) {
            $current?->delete();
        } elseif ($current === null) {
            $product->company->notifications()->create(['kind' => $kind, 'item_id' => $product->item_id]);
        } elseif ($kind !== $current->kind) {
            $isWorse = $kind->severity() > $current->kind->severity();
            $current->update([
                'kind' => $kind,
                ...($isWorse ? ['read_at' => null, 'read_by_player_uuid' => null, 'created_at' => now()] : []),
            ]);
        }
    }

    public static function order(Company $company, WholesaleOrder $order, CompanyNotificationKind $kind): void
    {
        $company->notifications()->create(['kind' => $kind, 'wholesale_order_id' => $order->id]);
    }
}

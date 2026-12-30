<?php

namespace App\Actions\Wholesale;

use App\Actions\Shop\Shop;
use App\Enums\BankTransactionType;
use App\Enums\CompanyNotificationKind;
use App\Enums\StockChangeReason;
use App\Models\Company;
use App\Models\Player;
use App\Models\WholesaleOrder;
use App\Support\BankBalance;
use App\Support\CompanyNotifications;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Takes an order from placed to ready and handed over, or cancels it. */
class ChangeOrder
{
    /** Everyone who works at the wholesaler can prepare an order. The buyer cannot cancel it anymore. */
    public function markReady(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer) use ($player, $companyId): void {
            self::authorize($wholesaler->id === $companyId && $wholesaler->roleOf($player) !== null);
            self::requireStatus($order, 'placed');

            $order->update(['ready_at' => now(), 'ready_by_player_uuid' => $player->uuid]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderReady);
        });
    }

    /**
     * Gives the items to the buyer and the money to the wholesaler. The employee checks the CoC card in the game first.
     *
     * @param  string  $collectorUuid  the owner or a manager of the buyer
     *
     * @throws ValidationException when the order is not ready, or the collector may not collect for the buyer
     */
    public function deliver(Player $player, int $companyId, int $orderId, string $collectorUuid): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer) use ($player, $companyId, $collectorUuid): void {
            self::authorize($wholesaler->id === $companyId && $wholesaler->roleOf($player) !== null);
            self::requireStatus($order, 'ready');
            $collector = self::collectors($buyer)[$collectorUuid]
                ?? throw ValidationException::withMessages(['collector' => __('dashboard.wholesale.cannot_collect')]);

            $this->moveStock($order, $buyer, $collector, StockChangeReason::OrderDelivered);
            $this->pay($order, $wholesaler, BankTransactionType::TransferIn, 'delivery', $buyer->name, $player);
            $order->update([
                'delivered_at' => now(), 'delivered_by_player_uuid' => $player->uuid, 'collected_by_player_uuid' => $collector->uuid,
            ]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderDelivered);
        });
    }

    /**
     * Gives the money back to the buyer and the items back to the wholesaler. The buyer can do this until the order is
     * ready, and the wholesaler until it is handed over. Only an owner or manager can.
     */
    public function cancel(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer) use ($player, $companyId): void {
            self::authorize(in_array($companyId, [$wholesaler->id, $buyer->id], true));
            [$company, $other] = $wholesaler->id === $companyId ? [$wholesaler, $buyer] : [$buyer, $wholesaler];
            self::authorize(in_array($company->roleOf($player), ['owner', 'manager'], true));
            self::requireStatus($order, 'placed', ...($company->is($wholesaler) ? ['ready'] : []));

            $this->moveStock($order, $wholesaler, $player, StockChangeReason::OrderCancelled);
            $this->pay($order, $buyer, BankTransactionType::Refund, 'refund', $wholesaler->name, $player);
            $order->update(['cancelled_at' => now(), 'cancelled_by_player_uuid' => $player->uuid]);
            CompanyNotifications::order($other, $order, CompanyNotificationKind::OrderCancelled);
        });
    }

    /**
     * Finds the owner and managers, who are the only ones with a CoC card.
     *
     * @return array<string, Player> by their UUID
     */
    public static function collectors(Company $company): array
    {
        return $company->employees->filter(fn (Player $player): bool => $company->roleOf($player) === 'manager')
            ->sortBy(fn (Player $player): string => strtolower($player->username))
            ->prepend($company->owner)->filter()->keyBy('uuid')->all();
    }

    /** @param  Closure(WholesaleOrder, Company, Company): void  $change  gets the order, the wholesaler and the buyer */
    private function change(int $orderId, Closure $change): void
    {
        // Before the transaction, because the companies are locked before anything else is read. They never change.
        $order = WholesaleOrder::query()->findOrFail($orderId);
        DB::transaction(function () use ($order, $change): void {
            $companies = PlaceOrders::lockCompanies([$order->wholesaler_company_id, $order->buyer_company_id]);
            $order = WholesaleOrder::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $change($order, $companies[$order->wholesaler_company_id], $companies[$order->buyer_company_id]);
        });
    }

    /** Adds the items of the order. Staff cannot remove a product with an open order, so every product still exists. */
    private function moveStock(WholesaleOrder $order, Company $company, Player $player, StockChangeReason $reason): void
    {
        $products = $company->products()->with('item')->whereIn('item_id', $order->items->pluck('item_id'))
            ->orderBy('id')->lockForUpdate()->get()->keyBy('item_id');
        foreach ($order->items as $line) {
            Shop::changeStock($products[$line->item_id], $player, $reason, $line->quantity, 'order', $order);
        }
    }

    private function pay(
        WholesaleOrder $order, Company $company, BankTransactionType $type, string $key, string $otherName, Player $player,
    ): void {
        $main = $company->bankAccounts()->orderBy('id')->lockForUpdate()->firstOrFail();
        BankBalance::book($main, $type, $order->total, "order:{$order->id}:{$key}", "Order #{$order->id}: {$otherName}", $player);
    }

    private static function authorize(bool $allowed): void
    {
        throw_unless($allowed, AuthorizationException::class);
    }

    private static function requireStatus(WholesaleOrder $order, string ...$statuses): void
    {
        if (! in_array($order->status(), $statuses, true)) {
            throw ValidationException::withMessages(['order' => __('dashboard.wholesale.status_changed')]);
        }
    }
}

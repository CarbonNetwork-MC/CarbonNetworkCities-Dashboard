<?php

namespace App\Actions\Wholesale;

use App\Actions\Salaries\StoreEarnings;
use App\Actions\Shop\Shop;
use App\Enums\BankTransactionType;
use App\Enums\CompanyNotificationKind;
use App\Enums\StockChangeReason;
use App\Models\Company;
use App\Models\Player;
use App\Models\WholesaleOrder;
use App\Support\BankBalance;
use App\Support\CompanyNotifications;
use App\Support\Money;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Takes an order from placed to ready and handed over, or cancels it. An order with a receiver is shipped instead of made
 * ready, and the receiver hands it over after it arrives. The company that hands over the order can also bring it to a plot
 * of the buyer. Then someone who works there first leaves with it.
 */
class ChangeOrder
{
    /** Everyone who works at the wholesaler can prepare an order. The buyer cannot cancel it anymore. */
    public function markReady(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer) use ($player, $companyId): void {
            self::authorize($wholesaler->id === $companyId && $wholesaler->roleOf($player) !== null);
            self::requireStatus($order, 'placed');
            self::authorize($order->receiver_company_id === null);

            $order->update(['ready_at' => now(), 'ready_by_player_uuid' => $player->uuid]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderReady);
        });
    }

    /**
     * Sends the order to the receiver and pays the wholesaler, whose work is done. Nobody can cancel the order anymore.
     * It arrives after the days of the country of the receiver.
     */
    public function ship(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer, ?Company $receiver) use ($player, $companyId): void {
            self::authorize($receiver !== null && $wholesaler->id === $companyId && $wholesaler->roleOf($player) !== null);
            self::requireStatus($order, 'placed');

            $this->pay($order, $order->total, $wholesaler, BankTransactionType::TransferIn, 'delivery', $buyer->name, $player);
            $order->update([
                'shipped_at' => now(), 'shipped_by_player_uuid' => $player->uuid,
                'arrives_at' => now()->addDays($receiver->country->delivery_days ?? 1),
            ]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderShipped);
            CompanyNotifications::order($receiver, $order, CompanyNotificationKind::OrderExpected);
        });
    }

    /** Everyone who works at the company that hands over the order can bring it. Nobody can cancel it during the ride. */
    public function take(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer, ?Company $receiver) use ($player, $companyId): void {
            $giver = $receiver ?? $wholesaler;
            self::authorize($order->isBrought() && $giver->id === $companyId && $giver->roleOf($player) !== null);
            self::requireStatus($order, $receiver === null ? 'ready' : 'arrived');

            $order->update(['taken_at' => now(), 'driver_player_uuid' => $player->uuid]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderDriving);
        });
    }

    /** Stops the ride, so someone else can bring the order. Only the driver, the owner and managers can do this. */
    public function giveBack(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer, ?Company $receiver) use ($player, $companyId): void {
            $giver = $receiver ?? $wholesaler;
            $role = $giver->id === $companyId ? $giver->roleOf($player) : null;
            self::authorize($role !== null && ($role !== 'employee' || $order->driver_player_uuid === $player->uuid));
            self::requireStatus($order, 'driving');

            $order->update(['taken_at' => null, 'driver_player_uuid' => null]);
            $buyer->notifications()->where('wholesale_order_id', $order->id)->where('kind', CompanyNotificationKind::OrderDriving)->delete();
        });
    }

    /**
     * Gives the items to the buyer and the money to the company that hands them over. That is the receiver, who gets the
     * delivery fee, or otherwise the wholesaler. The employee checks the CoC card in the game first. Only the driver hands
     * over an order that is brought, and earns what that costs.
     *
     * @param  string  $collectorUuid  someone from `collectors()`
     *
     * @throws ValidationException when the order is not ready, or the collector may not accept it for the buyer
     */
    public function deliver(Player $player, int $companyId, int $orderId, string $collectorUuid): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer, ?Company $receiver) use ($player, $companyId, $collectorUuid): void {
            $giver = $receiver ?? $wholesaler;
            self::authorize($giver->id === $companyId && $giver->roleOf($player) !== null);
            self::requireStatus($order, match (true) {
                $order->isBrought() => 'driving',
                $receiver === null => 'ready',
                default => 'arrived',
            });
            self::authorize(! $order->isBrought() || $order->driver_player_uuid === $player->uuid);
            $collector = self::collectors($order, $buyer)[$collectorUuid]
                ?? throw ValidationException::withMessages(['collector' => __(
                    $order->isBrought() ? 'dashboard.delivery.cannot_accept' : 'dashboard.wholesale.cannot_collect',
                )]);

            $this->moveStock($order, $buyer, $collector, StockChangeReason::OrderDelivered);
            if ($receiver === null) {
                $this->pay($order, $order->total, $giver, BankTransactionType::TransferIn, 'delivery', $buyer->name, $player);
            } elseif (Money::toCents($order->delivery_fee) > 0) {
                $this->pay($order, $order->delivery_fee, $giver, BankTransactionType::TransferIn, 'reception', $buyer->name, $player);
            }
            if (Money::toCents($order->shop_delivery_fee ?? '0') > 0) {
                $this->pay($order, $order->shop_delivery_fee, $giver, BankTransactionType::TransferIn, 'shop', $buyer->name, $player);
                StoreEarnings::delivery($giver, $order, $player);
            }
            $order->update([
                'delivered_at' => now(), 'delivered_by_player_uuid' => $player->uuid, 'collected_by_player_uuid' => $collector->uuid,
            ]);
            CompanyNotifications::order($buyer, $order, CompanyNotificationKind::OrderDelivered);
        });
    }

    /**
     * Gives the money back to the buyer and the items back to the wholesaler. The buyer can do this until the order is
     * ready or shipped, and the wholesaler until it is handed over or shipped. Only an owner or manager can.
     */
    public function cancel(Player $player, int $companyId, int $orderId): void
    {
        $this->change($orderId, function (WholesaleOrder $order, Company $wholesaler, Company $buyer) use ($player, $companyId): void {
            self::authorize(in_array($companyId, [$wholesaler->id, $buyer->id], true));
            [$company, $other] = $wholesaler->id === $companyId ? [$wholesaler, $buyer] : [$buyer, $wholesaler];
            self::authorize(in_array($company->roleOf($player), ['owner', 'manager'], true));
            self::requireStatus($order, 'placed', ...($company->is($wholesaler) ? ['ready'] : []));

            $this->moveStock($order, $wholesaler, $player, StockChangeReason::OrderCancelled);
            $this->pay($order, $order->paid(), $buyer, BankTransactionType::Refund, 'refund', $wholesaler->name, $player);
            $order->update(['cancelled_at' => now(), 'cancelled_by_player_uuid' => $player->uuid]);
            CompanyNotifications::order($other, $order, CompanyNotificationKind::OrderCancelled);
        });
    }

    /**
     * Finds who can accept the order for the buyer. Those are the owner and managers, who are the only ones with a CoC
     * card, and everyone who works there when the order is brought.
     *
     * @return array<string, Player> by their UUID
     */
    public static function collectors(WholesaleOrder $order, Company $buyer): array
    {
        return ($order->isBrought() ? $buyer->managers()->merge($buyer->employees) : $buyer->managers())
            ->sortBy(fn (Player $player): string => strtolower($player->username))
            ->prepend($buyer->owner)->filter()->keyBy('uuid')->all();
    }

    /** @param  Closure(WholesaleOrder, Company, Company, Company|null): void  $change  gets the order, the wholesaler, the buyer and the receiver */
    private function change(int $orderId, Closure $change): void
    {
        // Before the transaction, because the companies are locked before anything else is read. They never change.
        $order = WholesaleOrder::query()->findOrFail($orderId);
        DB::transaction(function () use ($order, $change): void {
            $companies = PlaceOrders::lockCompanies(array_values(array_filter(
                [$order->wholesaler_company_id, $order->buyer_company_id, $order->receiver_company_id],
            )));
            $order = WholesaleOrder::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            $change(
                $order, $companies[$order->wholesaler_company_id], $companies[$order->buyer_company_id],
                $order->receiver_company_id === null ? null : $companies[$order->receiver_company_id],
            );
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
        WholesaleOrder $order, string $amount, Company $company, BankTransactionType $type, string $key, string $otherName, Player $player,
    ): void {
        $main = $company->bankAccounts()->orderBy('id')->lockForUpdate()->firstOrFail();
        BankBalance::book($main, $type, $amount, "order:{$order->id}:{$key}", "Order #{$order->id}: {$otherName}", $player);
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

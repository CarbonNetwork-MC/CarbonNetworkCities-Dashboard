<?php

namespace App\Actions\Wholesale;

use App\Actions\Companies\ChangeCompany;
use App\Actions\Shop\Shop;
use App\Enums\BankTransactionType;
use App\Enums\CompanyNotificationKind;
use App\Enums\StockChangeReason;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Player;
use App\Models\Plot;
use App\Models\WholesaleOrder;
use App\Support\BankBalance;
use App\Support\CompanyNotifications;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Orders products for a company at one or more wholesalers. */
class PlaceOrders
{
    /**
     * Makes one order per wholesaler, or none at all. The items leave the stock of the wholesaler and the money leaves
     * the company at once. The wholesaler gets the money when the items are handed over, or sent to a receiver.
     *
     * @param  array<int, int<1, max>>  $quantities  by the ID of the product of the wholesaler
     * @param  string  $shownTotal  what the page showed, so nobody pays more than they saw
     * @param  array<int, int>  $receivers  who receives the order in the country of the buyer, by the ID of the
     *                                      wholesaler; without one the buyer collects it there
     * @param  array<int, int>  $plots  where the order is brought to, by the ID of the wholesaler; without one the buyer
     *                                  collects it at the wholesaler or the receiver
     * @param  string  $requestId  a UUID that is unique for this form
     * @return Collection<int, WholesaleOrder>
     *
     * @throws AuthorizationException when the player is not the owner or a manager
     * @throws ValidationException when a product cannot be ordered, the total changed or there is not enough stock or money
     */
    public function handle(Player $player, int $buyerId, array $quantities, string $shownTotal, string $requestId, array $receivers = [], array $plots = []): Collection
    {
        // Before the transaction, because the companies are locked before anything else is read. A product never moves
        // to another company.
        $wholesalerIds = CompanyProduct::query()->whereKey(array_keys($quantities))->distinct()->pluck('company_id');
        $receivers = array_intersect_key($receivers, $wholesalerIds->flip()->all());
        $plots = array_intersect_key($plots, $wholesalerIds->flip()->all());

        return DB::transaction(function () use (
            $player, $buyerId, $quantities, $shownTotal, $requestId, $receivers, $plots, $wholesalerIds,
        ): Collection {
            // Before the companies, as when a plot gets another owner.
            Plot::query()->whereKey($plots)->orderBy('id')->lockForUpdate()->get();
            $companies = self::lockCompanies(array_values([$buyerId, ...$wholesalerIds, ...$receivers]));
            $buyer = $companies[$buyerId];
            throw_unless(in_array($buyer->roleOf($player), ['owner', 'manager'], true), AuthorizationException::class);
            $existing = $buyer->purchases()->where('request_id', $requestId)->get();
            if ($existing->isNotEmpty()) {
                return $existing->toBase();
            }

            $products = CompanyProduct::query()->with('item')->whereKey(array_keys($quantities))->orderBy('id')->lockForUpdate()->get();
            $this->check($buyer, $companies, $products, $quantities);
            $fees = $this->fees($buyer, $companies, $receivers);
            $shopFees = $this->shopFees($buyer, $companies, $receivers, $plots);
            $totals = $products->groupBy('company_id')->map(fn (Collection $products): int => $products->sum(
                fn (CompanyProduct $product): int => Money::toCents($product->price) * $quantities[$product->id],
            ));
            if ($totals->contains(0)) {
                self::fail('quantities', __('dashboard.shop.nothing_to_pay'));
            }
            $sum = (int) $totals->sum() + array_sum($fees) + array_sum($shopFees);
            if (Money::fromCents($sum) !== $shownTotal) {
                self::fail('quantities', __('dashboard.wholesale.total_changed'));
            }
            // The first account of a company is Main.
            $main = $buyer->bankAccounts()->orderBy('id')->lockForUpdate()->firstOrFail();
            if (Money::toCents((string) $main->balance) < $sum) {
                self::fail('quantities', __('dashboard.wholesale.not_enough_money'));
            }

            return $products->groupBy('company_id')->map(function (Collection $products, int $wholesalerId) use (
                $player, $buyer, $companies, $quantities, $requestId, $totals, $main, $receivers, $fees, $plots, $shopFees,
            ): WholesaleOrder {
                $wholesaler = $companies[$wholesalerId];
                $order = $buyer->purchases()->create([
                    'wholesaler_company_id' => $wholesaler->id, 'ordered_by_player_uuid' => $player->uuid,
                    'receiver_company_id' => $receivers[$wholesalerId] ?? null, 'request_id' => $requestId,
                    'total' => Money::fromCents($totals[$wholesalerId]), 'delivery_fee' => Money::fromCents($fees[$wholesalerId] ?? 0),
                    'plot_id' => $plots[$wholesalerId] ?? null,
                    'shop_delivery_fee' => isset($shopFees[$wholesalerId]) ? Money::fromCents($shopFees[$wholesalerId]) : null,
                ]);
                foreach ($products as $product) {
                    $quantity = $quantities[$product->id];
                    $order->items()->create(['item_id' => $product->item_id, 'quantity' => $quantity, 'price' => $product->price]);
                    Shop::changeStock($product, $player, StockChangeReason::Order, -$quantity, "quantities.{$product->id}", $order);
                }
                if (! BankBalance::book(
                    $main, BankTransactionType::Payment, $order->paid(), "order:{$order->id}:payment",
                    "Order #{$order->id}: {$wholesaler->name}", $player,
                )) {
                    self::fail('quantities', __('dashboard.wholesale.not_enough_money'));
                }
                CompanyNotifications::order($wholesaler, $order, CompanyNotificationKind::OrderPlaced);

                return $order;
            })->values()->toBase();
        });
    }

    /**
     * Locks in the same order as Cities, the lowest ID first, because two companies can order from each other.
     *
     * @param  list<int>  $ids
     * @return array<int, Company> by their ID
     *
     * @throws ValidationException when one of them is closed
     */
    public static function lockCompanies(array $ids): array
    {
        $ids = array_unique($ids);
        sort($ids);

        return array_combine($ids, array_map(ChangeCompany::lock(...), $ids));
    }

    /**
     * @param  array<int, Company>  $companies
     * @param  Collection<int, CompanyProduct>  $products
     * @param  array<int, int>  $quantities
     */
    private function check(Company $buyer, array $companies, Collection $products, array $quantities): void
    {
        $ownItems = $buyer->products()->pluck('item_id');
        $canOrder = fn (CompanyProduct $product): bool => $product->company_id !== $buyer->id
            && $companies[$product->company_id]->isWholesaler() && $product->canBeSold() && $ownItems->contains($product->item_id);
        if ($quantities === [] || $products->count() !== count($quantities) || ! $products->every($canOrder)) {
            self::fail('quantities', __('dashboard.shop.not_for_sale'));
        }
        foreach ($products as $product) {
            if ($product->max_per_order !== null && $quantities[$product->id] > $product->max_per_order) {
                self::fail("quantities.{$product->id}", __('dashboard.wholesale.too_many', ['max' => $product->max_per_order]));
            }
        }
    }

    /**
     * Checks who receives the orders.
     *
     * @param  array<int, Company>  $companies
     * @param  array<int, int>  $receivers
     * @return array<int, int> what each receiver asks in cents, by the ID of the wholesaler
     */
    private function fees(Company $buyer, array $companies, array $receivers): array
    {
        $allowed = Company::query()->receivesFor($buyer)->whereKey($receivers)->get()->keyBy('id');
        $fees = [];
        foreach ($receivers as $wholesalerId => $receiverId) {
            if (! $companies[$wholesalerId]->isAbroadFrom($buyer) || ! $allowed->has($receiverId)) {
                self::fail("receivers.{$wholesalerId}", __('dashboard.trade.cannot_receive'));
            }
            $fees[$wholesalerId] = Money::toCents((string) $allowed[$receiverId]->delivery_fee);
        }

        return $fees;
    }

    /**
     * Checks where the orders are brought to. The receiver brings an order that it receives, and otherwise the wholesaler.
     *
     * @param  array<int, Company>  $companies
     * @param  array<int, int>  $receivers
     * @param  array<int, int>  $plots
     * @return array<int, int> what bringing each order costs in cents, by the ID of the wholesaler
     */
    private function shopFees(Company $buyer, array $companies, array $receivers, array $plots): array
    {
        $fees = [];
        foreach ($plots as $wholesalerId => $plotId) {
            $giver = $companies[$receivers[$wholesalerId] ?? $wholesalerId];
            if (! $buyer->plotsFor($giver)->contains($plotId)) {
                self::fail("plots.{$wholesalerId}", __('dashboard.delivery.cannot_bring'));
            }
            $fees[$wholesalerId] = Money::toCents((string) $giver->shop_delivery_fee);
        }

        return $fees;
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}

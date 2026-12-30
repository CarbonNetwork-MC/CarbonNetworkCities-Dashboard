<?php

namespace App\Support;

use App\Models\Company;
use App\Models\CompanySale;
use App\Models\CompanySaleItem;
use App\Models\Item;
use App\Models\Player;
use stdClass;

/** What a company sold in the last seven days. Only paid sales count, without what a customer paid extra. */
class WeekOverview
{
    /**
     * @return array{
     *     revenue: string,
     *     sales: int,
     *     customer: array{name: string, amount: string}|null,
     *     best: array{name: string, quantity: int, amount: string}|null,
     *     worst: array{name: string, quantity: int, amount: string}|null,
     * } `worst` is null when only one product was sold
     */
    public static function of(Company $company): array
    {
        $since = now()->subWeek();
        $customers = CompanySale::query()->whereBelongsTo($company)->where('paid_at', '>=', $since)
            ->groupBy('customer_player_uuid')
            ->selectRaw('customer_player_uuid, COUNT(*) AS sales, SUM(total) AS amount')
            ->orderByDesc('amount')->orderBy('customer_player_uuid')->toBase()->get();
        $products = CompanySaleItem::query()
            ->join('company_sales', 'company_sales.id', '=', 'company_sale_items.company_sale_id')
            ->where('company_sales.company_id', $company->id)->where('company_sales.paid_at', '>=', $since)
            ->groupBy('item_id')
            ->selectRaw('item_id, SUM(quantity) AS quantity, SUM(quantity * price) AS amount')
            ->orderByDesc('quantity')->orderByDesc('amount')->orderBy('item_id')->toBase()->get();

        $customer = $customers->firstWhere('customer_player_uuid', '!=', null);
        $product = fn (stdClass $row): array => [
            'name' => Item::query()->whereKey($row->item_id)->firstOrFail()->plainName(),
            'quantity' => (int) $row->quantity,
            'amount' => self::amount($row->amount),
        ];

        return [
            'revenue' => self::amount($customers->sum('amount')),
            'sales' => (int) $customers->sum('sales'),
            'customer' => $customer === null ? null : [
                'name' => Player::query()->whereKey($customer->customer_player_uuid)->firstOrFail()->username,
                'amount' => self::amount($customer->amount),
            ],
            'best' => $products->isEmpty() ? null : $product($products->first()),
            'worst' => $products->count() < 2 ? null : $product($products->last()),
        ];
    }

    /** The database returns a sum as text or as a float. */
    private static function amount(mixed $sum): string
    {
        return Money::fromCents((int) round((float) $sum * 100));
    }
}

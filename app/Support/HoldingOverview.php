<?php

namespace App\Support;

use App\Models\Company;
use App\Models\CompanyBankAccount;
use App\Models\CompanyEarning;
use App\Models\CompanyProduct;
use App\Models\CompanySale;
use App\Models\WholesaleOrder;
use Illuminate\Database\Eloquent\Builder;

/** What the owner and manager of a holding see of all its companies together. */
class HoldingOverview
{
    /**
     * @return array{
     *     companies: list<array{company: Company, balance: string, revenue: string, stock: int, orders: int, salaries: string}>,
     *     total: array{balance: string, revenue: string, stock: int, orders: int, salaries: string},
     * } The holding itself comes first. `revenue` is of the last seven days, and `stock` counts products with a low stock.
     */
    public static function of(Company $holding): array
    {
        $companies = [$holding, ...$holding->subsidiaries()->with(['country', 'type'])->orderBy('name')->get()->all()];
        $ids = array_map(fn (Company $company): int => $company->id, $companies);

        $balances = self::sums(CompanyBankAccount::query(), 'company_id, SUM(balance) AS amount', $ids);
        $revenues = self::sums(CompanySale::query()->where('paid_at', '>=', now()->subWeek()), 'company_id, SUM(total) AS amount', $ids);
        $salaries = self::sums(CompanyEarning::query()->whereNull('company_payout_id'), 'company_id, SUM(amount) AS amount', $ids);
        $stock = CompanyProduct::query()->whereIn('company_id', $ids)
            ->where(fn (Builder $query) => $query->whereColumn('stock', '<=', 'critical_stock')->orWhereColumn('stock', '<=', 'warning_stock'))
            ->groupBy('company_id')->selectRaw('company_id, COUNT(*) AS products')->toBase()->pluck('products', 'company_id');
        $orders = WholesaleOrder::query()->open()->where(fn (Builder $query) => $query->whereIn('buyer_company_id', $ids)
            ->orWhereIn('wholesaler_company_id', $ids)->orWhereIn('receiver_company_id', $ids))->get();

        $rows = [];
        foreach ($companies as $company) {
            $rows[] = [
                'company' => $company,
                'balance' => Money::fromCents($balances[$company->id] ?? 0),
                'revenue' => Money::fromCents($revenues[$company->id] ?? 0),
                'stock' => (int) ($stock[$company->id] ?? 0),
                'orders' => $orders->filter(fn (WholesaleOrder $order): bool => in_array(
                    $company->id, [$order->buyer_company_id, $order->wholesaler_company_id, $order->receiver_company_id], true,
                ))->count(),
                'salaries' => Money::fromCents($salaries[$company->id] ?? 0),
            ];
        }

        return [
            'companies' => $rows,
            'total' => [
                'balance' => Money::fromCents(array_sum($balances)),
                'revenue' => Money::fromCents(array_sum($revenues)),
                'stock' => array_sum(array_column($rows, 'stock')),
                // An order between two of the companies counts once.
                'orders' => $orders->count(),
                'salaries' => Money::fromCents(array_sum($salaries)),
            ],
        ];
    }

    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  literal-string  $select
     * @param  list<int>  $companyIds
     * @return array<int, int> cents by the id of the company
     */
    private static function sums(Builder $query, string $select, array $companyIds): array
    {
        return $query->whereIn('company_id', $companyIds)->groupBy('company_id')
            ->selectRaw($select)->toBase()->pluck('amount', 'company_id')
            ->map(fn (mixed $sum): int => Money::toCents(Money::fromSum($sum)))->all();
    }
}

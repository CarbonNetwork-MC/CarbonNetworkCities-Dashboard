<?php

namespace App\Actions\Salaries;

use App\Enums\EarningKind;
use App\Enums\TipScheme;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanySale;
use App\Models\Player;
use App\Models\WholesaleOrder;
use App\Support\Money;
use App\Support\SalaryWeek;

/** Stores what people earn at the moment a sale is paid, or an order is brought to the buyer. */
class StoreEarnings
{
    /**
     * Call it in the transaction that pays the sale, after locking the company. Only people who work there earn
     * something, so the salary and tip of an owner or of someone who left stay with the company.
     */
    public static function handle(Company $company, CompanySale $sale, CompanyBankTransaction $payment): void
    {
        $employees = $company->employees()->orderBy('players.uuid')->get()->keyBy('uuid');
        $seller = $employees->get($sale->seller_player_uuid ?? '');
        if ($seller !== null) {
            $percentage = self::percentage($company, $seller);
            // The percentage has two decimals, so it counts in parts of ten thousand. Half a cent is rounded up.
            $salary = intdiv(Money::toCents($sale->total) * Money::toCents($percentage) + 5000, 10000);
            self::store($sale, $seller->uuid, EarningKind::Salary, $salary);
        }

        $tip = Money::toCents($payment->amount) - Money::toCents($sale->total);
        if ($company->tip_scheme === TipScheme::Seller) {
            if ($seller !== null) {
                self::store($sale, $seller->uuid, EarningKind::Tip, $tip);
            }
        } elseif ($employees->isNotEmpty()) {
            // Cents that cannot be shared go to the seller, or stay with the company.
            $share = intdiv($tip, $employees->count());
            foreach ($employees as $employee) {
                $rest = $employee->is($seller) ? $tip % $employees->count() : 0;
                self::store($sale, $employee->uuid, EarningKind::Tip, $share + $rest);
            }
        }
    }

    /**
     * Gives the driver of an order all delivery costs. Like the salary of a sale, they stay with the company when the owner
     * or someone of the holding drives. Call it in the transaction that hands over the order, after locking the company.
     */
    public static function delivery(Company $company, WholesaleOrder $order, Player $driver): void
    {
        if (Money::toCents($order->shop_delivery_fee ?? '0') > 0 && $company->employees()->whereKey($driver->uuid)->exists()) {
            $company->earnings()->create([
                'wholesale_order_id' => $order->id, 'player_uuid' => $driver->uuid, 'kind' => EarningKind::Delivery,
                'amount' => $order->shop_delivery_fee, 'week_start' => SalaryWeek::current(),
            ]);
        }
    }

    /** @param  Player  $employee  from the employees of the company */
    public static function percentage(Company $company, Player $employee): string
    {
        $own = $employee->getRelationValue('pivot')->salary_percentage;

        return $own === null ? $company->salary_percentage : number_format((float) $own, 2, '.', '');
    }

    private static function store(CompanySale $sale, string $playerUuid, EarningKind $kind, int $cents): void
    {
        if ($cents > 0) {
            $sale->earnings()->create([
                'company_id' => $sale->company_id, 'player_uuid' => $playerUuid, 'kind' => $kind,
                'amount' => Money::fromCents($cents), 'week_start' => SalaryWeek::current(),
            ]);
        }
    }
}

<?php

namespace App\Actions\Salaries;

use App\Actions\Shop\Shop;
use App\Enums\TipScheme;
use App\Models\Player;
use Illuminate\Support\Facades\DB;

class SaveSalarySettings
{
    /**
     * Only sales that are paid from now on use the new settings.
     *
     * A manager cannot change what they earn themself. They keep their percentage as their own when they change the
     * one of the company.
     *
     * @param  string  $percentage  from 0 to 100, with at most two decimals
     * @param  array<string, string|null>  $own  the percentages by the UUID of the employee, or null for the one of the company
     */
    public function handle(Player $player, int $companyId, string $percentage, TipScheme $tipScheme, array $own): void
    {
        DB::transaction(function () use ($player, $companyId, $percentage, $tipScheme, $own): void {
            $company = Shop::lock($player, $companyId, managersOnly: true);
            foreach ($company->employees()->get() as $employee) {
                $isSelf = $employee->is($player);
                if ($isSelf && (float) $percentage === (float) $company->salary_percentage) {
                    continue;
                }
                if ($isSelf || array_key_exists($employee->uuid, $own)) {
                    $company->employees()->updateExistingPivot($employee->uuid, [
                        'salary_percentage' => $isSelf ? StoreEarnings::percentage($company, $employee) : $own[$employee->uuid],
                    ]);
                }
            }
            $company->update(['salary_percentage' => $percentage, 'tip_scheme' => $tipScheme]);
        });
    }
}

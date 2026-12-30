<?php

namespace App\Actions\Salaries;

use App\Actions\Shop\Shop;
use App\Enums\BankAccountType;
use App\Enums\BankTransactionType;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use App\Support\BankBalance;
use App\Support\Money;
use App\Support\SalaryWeek;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Moves the salary and tips of a finished week from the company to the people who earned them. */
class PaySalaries
{
    /**
     * Pays everyone or nobody.
     *
     * @param  string  $week  the Monday, such as `2026-12-28`
     * @param  string|null  $playerUuid  pays one person instead of everyone
     * @return int how many people were paid
     *
     * @throws ValidationException when the week is not over, everything is paid already, the company does not have
     *                             enough money or someone has no checking account
     */
    public function handle(Player $payer, int $companyId, string $week, ?string $playerUuid = null): int
    {
        return DB::transaction(function () use ($payer, $companyId, $week, $playerUuid): int {
            $company = Shop::lock($payer, $companyId, managersOnly: true);
            if (! SalaryWeek::isOver($week)) {
                self::fail('week_not_over');
            }
            $earnings = $company->earnings()->with('player')->where('week_start', $week)->whereNull('company_payout_id')
                ->when($playerUuid !== null, fn ($query) => $query->where('player_uuid', $playerUuid))
                ->lockForUpdate()->get()->groupBy('player_uuid');
            if ($earnings->isEmpty()) {
                self::fail('nothing_to_pay');
            }

            // The first account of a company is Main. Cities also locks the company before its accounts.
            $main = $company->bankAccounts()->orderBy('id')->lockForUpdate()->firstOrFail();
            $accounts = PersonalBankAccount::query()->whereIn('player_uuid', $earnings->keys())
                ->where('type', BankAccountType::Checking)->where('currency', $main->currency)
                ->orderBy('id')->lockForUpdate()->get()->groupBy('player_uuid');
            foreach ($earnings as $uuid => $rows) {
                $player = $rows->firstOrFail()->player;
                $account = $accounts->get($uuid)?->first() ?? self::fail('no_account', ['player' => $player->username]);
                $amount = Money::fromCents($rows->sum(fn ($row): int => Money::toCents($row->amount)));
                $key = "salary:{$company->id}:{$week}:{$uuid}";
                if (! BankBalance::change($main, false, $amount)) {
                    self::fail('not_enough_money');
                }
                self::record($main, BankTransactionType::TransferOut, $amount, $key, "Salary {$week}: {$player->username}", [
                    'player_uuid' => $payer->uuid,
                ]);
                BankBalance::change($account, true, $amount);
                self::record($account, BankTransactionType::TransferIn, $amount, $key, "Salary {$week}: {$company->name}");

                $payout = $company->payouts()->create([
                    'player_uuid' => $uuid, 'week_start' => $week, 'amount' => $amount, 'paid_by_player_uuid' => $payer->uuid,
                ]);
                $company->earnings()->whereKey($rows->modelKeys())->update(['company_payout_id' => $payout->id]);
            }

            return $earnings->count();
        });
    }

    /** @param  array<string, string>  $extra */
    private static function record(
        PersonalBankAccount|CompanyBankAccount $account, BankTransactionType $type, string $amount, string $key,
        string $description, array $extra = [],
    ): void {
        $account->transactions()->create([
            'type' => $type, 'amount' => $amount, 'balance_after' => $account->balance, 'idempotency_key' => $key,
            'description' => $description, 'data' => ['salary' => true], ...$extra,
        ]);
    }

    /** @param  array<string, string>  $replace */
    private static function fail(string $text, array $replace = []): never
    {
        throw ValidationException::withMessages(['salary' => __("dashboard.salary.{$text}", $replace)]);
    }
}

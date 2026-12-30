<?php

namespace App\Support;

use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use Illuminate\Support\Facades\DB;

class BankBalance
{
    /**
     * Adds or takes money. Lock the account first, and store a transaction with the new balance in the same database
     * transaction.
     *
     * The database calculates, because PHP would turn the balance into a float. Without the cast MariaDB does that too.
     *
     * @param  string  $amount  a decimal of more than zero
     * @return bool false when there is not enough money
     */
    public static function change(PersonalBankAccount|CompanyBankAccount $account, bool $add, string $amount): bool
    {
        $changed = $add
            ? DB::update("UPDATE {$account->getTable()} SET balance = balance + CAST(? AS DECIMAL(16, 2)) WHERE id = ?", [$amount, $account->id])
            : DB::update(
                "UPDATE {$account->getTable()} SET balance = balance - CAST(? AS DECIMAL(16, 2)) WHERE id = ? AND balance >= CAST(? AS DECIMAL(16, 2))",
                [$amount, $account->id, $amount],
            );
        $account->refresh();

        return $changed === 1;
    }
}

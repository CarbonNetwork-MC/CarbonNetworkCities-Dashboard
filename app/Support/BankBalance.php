<?php

namespace App\Support;

use App\Enums\BankTransactionType;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use Illuminate\Support\Facades\DB;

class BankBalance
{
    /**
     * Changes the balance and stores the transaction. Lock the account first.
     *
     * @param  string  $key  unique for the account, so the same money never moves twice
     * @param  Player|null  $player  who did it; only a company account stores this
     * @param  array<string, mixed>|null  $data
     * @return bool false when there is not enough money
     */
    public static function book(
        PersonalBankAccount|CompanyBankAccount $account, BankTransactionType $type, string $amount, string $key,
        string $description, ?Player $player = null, ?array $data = null,
    ): bool {
        if (! self::change($account, ! $type->isOutgoing(), $amount)) {
            return false;
        }

        $account->transactions()->create([
            'type' => $type, 'amount' => $amount, 'balance_after' => $account->balance, 'idempotency_key' => $key,
            'description' => $description, 'data' => $data,
            ...($account instanceof CompanyBankAccount ? ['player_uuid' => $player?->uuid] : []),
        ]);

        return true;
    }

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

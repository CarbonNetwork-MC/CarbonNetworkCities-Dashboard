<?php

namespace App\Support;

use App\Enums\BankTransactionType;
use App\Models\BankTransaction;
use App\Models\CompanyBankAccount;
use App\Models\CompanyBankTransaction;
use App\Models\PersonalBankAccount;
use Illuminate\Contracts\Pagination\Paginator;

/** The history of a bank account for x-transactions. */
class Transactions
{
    public const DIRECTIONS = ['all', 'incoming', 'outgoing'];

    /**
     * Returns the newest transactions first. An unknown direction shows all of them.
     *
     * @return Paginator<int, covariant BankTransaction|CompanyBankTransaction>
     */
    public static function of(PersonalBankAccount|CompanyBankAccount $account, string $direction): Paginator
    {
        $query = $account instanceof CompanyBankAccount ? $account->transactions()->with('player') : $account->transactions();
        match ($direction) {
            'incoming' => $query->whereNotIn('type', BankTransactionType::outgoing()),
            'outgoing' => $query->whereIn('type', BankTransactionType::outgoing()),
            default => null,
        };

        return $query->orderByDesc('id')->simplePaginate(25);
    }
}

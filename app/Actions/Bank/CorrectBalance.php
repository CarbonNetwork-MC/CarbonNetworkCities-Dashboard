<?php

namespace App\Actions\Bank;

use App\Actions\Companies\ChangeCompany;
use App\Enums\AuditAction;
use App\Enums\BankTransactionType;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Adds or takes money when a balance is wrong. It is a transaction, so the owner sees it as well. */
class CorrectBalance
{
    /**
     * @param  numeric-string  $amount  more than zero, with at most two decimals
     * @param  string  $key  unique for this correction, so sending the form twice changes the balance once
     * @return bool false when this correction was already stored
     *
     * @throws ValidationException when there is not enough money or the company is closed
     */
    public function handle(
        User $actor, PersonalBankAccount|CompanyBankAccount $account, bool $add, string $amount, string $reason, string $key,
    ): bool {
        return DB::transaction(function () use ($actor, $account, $add, $amount, $reason, $key): bool {
            // The same order as in Cities: first the company, then the account.
            if ($account instanceof CompanyBankAccount) {
                ChangeCompany::lock($account->company_id);
            }
            $account->newQuery()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
            $key = "correction:{$key}";
            if ($account->transactions()->where('idempotency_key', $key)->exists()) {
                return false;
            }

            // The database calculates, because PHP would turn the balance into a float. Without the cast MariaDB does that too.
            $changed = $add
                ? DB::update("UPDATE {$account->getTable()} SET balance = balance + CAST(? AS DECIMAL(16, 2)) WHERE id = ?", [$amount, $account->id])
                : DB::update(
                    "UPDATE {$account->getTable()} SET balance = balance - CAST(? AS DECIMAL(16, 2)) WHERE id = ? AND balance >= CAST(? AS DECIMAL(16, 2))",
                    [$amount, $account->id, $amount],
                );
            if ($changed !== 1) {
                throw ValidationException::withMessages(['amount' => __('dashboard.bank.not_enough_money')]);
            }

            $type = $add ? BankTransactionType::TransferIn : BankTransactionType::TransferOut;
            $account->transactions()->create([
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $account->refresh()->balance,
                'idempotency_key' => $key,
                'description' => $reason,
                'data' => ['correction' => true],
                ...($account instanceof CompanyBankAccount ? ['player_uuid' => $actor->accountLink?->player_uuid] : []),
            ]);
            StaffAudit::record(
                $actor, AuditAction::BankAccountCorrected, $account,
                after: ['type' => $type->value, 'amount' => $amount, 'reason' => $reason],
                playerUuid: $account instanceof PersonalBankAccount ? $account->player_uuid : null,
            );

            return true;
        });
    }
}

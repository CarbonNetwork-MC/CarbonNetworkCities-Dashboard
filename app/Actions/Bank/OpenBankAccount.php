<?php

namespace App\Actions\Bank;

use App\Actions\Companies\ChangeCompany;
use App\Actions\World\ChangePlot;
use App\Enums\AuditAction;
use App\Enums\BankAccountType;
use App\Models\Company;
use App\Models\CompanyBankAccount;
use App\Models\PersonalBankAccount;
use App\Models\Player;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Opens an extra account in euros without money, with the same rules as BankRepository in Cities. */
class OpenBankAccount
{
    /** The same rule as BankAccountNames in Cities. */
    public const NAME_PATTERN = '/^[\p{L}\p{N}_-]+$/Du';

    public const MAX_NAME_LENGTH = 30;

    /** Per player and per company. BankRepository in Cities has the same limit. */
    public const MAX_ACCOUNTS = 10;

    /**
     * @throws ValidationException when the player does not exist, uses the name already or has too many accounts
     */
    public function forPlayer(User $actor, string $username, BankAccountType $type, ?string $name): PersonalBankAccount
    {
        $player = ChangePlot::player($username, 'playerName');

        return DB::transaction(function () use ($actor, $player, $type, $name): PersonalBankAccount {
            // Cities locks the same row, so two servers cannot pass the limit together.
            Player::query()->whereKey($player->uuid)->lockForUpdate()->firstOrFail();
            $this->check($player->personalBankAccounts(), $name);
            $account = $player->personalBankAccounts()->create([
                'type' => $type, 'name' => $name, 'currency' => 'EUR', 'opened_by_player_uuid' => $actor->accountLink?->player_uuid,
            ]);
            StaffAudit::record(
                $actor, AuditAction::BankAccountOpened, $account,
                after: ['type' => $type->value, 'name' => $name], playerUuid: $player->uuid,
            );

            return $account;
        });
    }

    /**
     * @throws ValidationException when the company is closed, uses the name already or has too many accounts
     */
    public function forCompany(User $actor, int $companyId, string $name): CompanyBankAccount
    {
        return DB::transaction(function () use ($actor, $companyId, $name): CompanyBankAccount {
            $company = ChangeCompany::lock($companyId);
            $this->check($company->bankAccounts(), $name);
            $account = $company->bankAccounts()->create([
                'name' => $name, 'currency' => 'EUR', 'opened_by_player_uuid' => $actor->accountLink?->player_uuid,
            ]);
            StaffAudit::record($actor, AuditAction::BankAccountOpened, $account, after: ['name' => $name]);

            return $account;
        });
    }

    /** @param  HasMany<PersonalBankAccount, Player>|HasMany<CompanyBankAccount, Company>  $accounts */
    private function check(HasMany $accounts, ?string $name): void
    {
        $names = $accounts->lockForUpdate()->pluck('name');
        if ($name !== null && $names->contains(fn (?string $other): bool => mb_strtolower($other ?? '') === mb_strtolower($name))) {
            throw ValidationException::withMessages(['name' => __('dashboard.bank.name_taken')]);
        }
        if ($names->count() >= self::MAX_ACCOUNTS) {
            throw ValidationException::withMessages(['name' => __('dashboard.bank.too_many', ['max' => self::MAX_ACCOUNTS])]);
        }
    }
}

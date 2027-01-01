<?php

namespace App\Actions\Companies;

use App\Enums\ApplicationStatus;
use App\Enums\BankTransactionType;
use App\Enums\CompanyFunction;
use App\Models\Company;
use App\Models\CompanyApplication;
use App\Models\Player;
use App\Models\Plot;
use App\Support\BankBalance;
use App\Support\Money;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Lets a player pay for an approved application, or withdraw one. */
class FinishApplication
{
    public function __construct(private readonly RegisterCompany $registerCompany) {}

    /**
     * Pays the fee and registers the company, or does neither. The plot and name are checked again, because they can
     * have changed since the application.
     *
     * @param  int|null  $accountId  a personal account of the player, only needed when there is a fee
     *
     * @throws AuthorizationException when it is the application of someone else
     * @throws ValidationException when it is not approved, there is not enough money or the company cannot be registered
     */
    public function pay(Player $player, int $applicationId, ?int $accountId): Company
    {
        $company = DB::transaction(function () use ($player, $applicationId, $accountId): Company {
            $application = self::lock($player, $applicationId, ApplicationStatus::Approved);
            $plot = Plot::query()->lockForUpdate()->find($application->plot_id)
                ?? throw ValidationException::withMessages(['plot' => __('dashboard.types.plot_not_found')]);
            RegisterCompany::checkOwner($plot, $player);
            $company = $this->registerCompany->register(
                $player->accountLink->user, $application->name, $player, $application->company_type_id, $plot,
            );
            if (Money::toCents($application->fee) > 0) {
                $this->payFee($player, $application, $company, $accountId);
            }
            $application->update(['status' => ApplicationStatus::Registered, 'company_id' => $company->id]);

            return $company;
        });
        $this->registerCompany->tellCities($company);

        return $company;
    }

    /**
     * @throws AuthorizationException when it is the application of someone else
     * @throws ValidationException when it is not open anymore
     */
    public function withdraw(Player $player, int $applicationId): void
    {
        DB::transaction(fn (): bool => self::lock($player, $applicationId, ...ApplicationStatus::open())
            ->update(['status' => ApplicationStatus::Withdrawn]));
    }

    /** The municipality of the country gets the fee. Without one, the money leaves the economy. */
    private function payFee(Player $player, CompanyApplication $application, Company $company, ?int $accountId): void
    {
        $key = "application:{$application->id}:fee";
        $municipality = Company::query()->withFunction(CompanyFunction::Municipality)
            ->where('country_id', $company->country_id)->lockForUpdate()->first();
        $account = $player->personalBankAccounts()->lockForUpdate()->find($accountId)
            ?? throw ValidationException::withMessages(['account' => __('dashboard.applications.choose_account')]);
        if (! BankBalance::book(
            $account, BankTransactionType::Payment, $application->fee, $key, "Registration: {$company->name}",
        )) {
            throw ValidationException::withMessages(['account' => __('dashboard.applications.not_enough_money')]);
        }
        if ($municipality !== null) {
            // The first account of a company is Main.
            BankBalance::book(
                $municipality->bankAccounts()->orderBy('id')->lockForUpdate()->firstOrFail(),
                BankTransactionType::TransferIn, $application->fee, $key, "Registration: {$company->name}", $player,
            );
        }
    }

    private static function lock(Player $player, int $applicationId, ApplicationStatus ...$allowed): CompanyApplication
    {
        $application = ReviewApplication::lock($applicationId, ...$allowed);
        throw_if($application->player_uuid !== $player->uuid, AuthorizationException::class);

        return $application;
    }
}

<?php

namespace App\Actions\Companies;

use App\Enums\CompanyAction;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use App\Models\WholesaleOrder;
use Illuminate\Validation\ValidationException;

class CloseCompany
{
    public function __construct(private readonly ChangeCompany $changeCompany) {}

    /**
     * Fires everyone, takes the company out of its holding and closes it. The company and its history stay in the database.
     *
     * @throws ValidationException when it still has plots, unpaid salaries, open orders or money, or is already closed
     */
    public function handle(User $actor, int $companyId): void
    {
        $this->changeCompany->handle($companyId, function (Company $company) use ($actor): bool {
            if ($company->plots()->exists()) {
                throw ValidationException::withMessages(['company' => __('dashboard.companies.has_plots')]);
            }
            if ($company->earnings()->whereNull('company_payout_id')->exists()) {
                throw ValidationException::withMessages(['company' => __('dashboard.companies.has_salaries')]);
            }
            if ($company->purchases()->open()->exists() || WholesaleOrder::query()->open()->handledBy($company)->exists()) {
                throw ValidationException::withMessages(['company' => __('dashboard.companies.has_orders')]);
            }
            // The lock waits for a payment that is still being stored.
            if ($company->bankAccounts()->lockForUpdate()->get()->contains(fn ($account): bool => (float) $account->balance > 0)) {
                throw ValidationException::withMessages(['company' => __('dashboard.companies.has_money')]);
            }

            foreach ($company->employees()->get() as $employee) {
                ChangeCompany::record(
                    $actor, $company, CompanyAction::Fired, $employee->uuid,
                    CompanyRole::from($employee->getRelationValue('pivot')->role),
                );
            }
            $company->employees()->detach();
            ChangeHolding::release($actor, $company);
            $company->update(['closed_at' => now()]);
            ChangeCompany::record($actor, $company, CompanyAction::Closed);

            return true;
        });
    }
}

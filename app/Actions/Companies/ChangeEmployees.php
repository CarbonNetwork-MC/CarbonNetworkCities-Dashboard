<?php

namespace App\Actions\Companies;

use App\Actions\World\ChangePlot;
use App\Enums\CompanyAction;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ChangeEmployees
{
    public function __construct(private readonly ChangeCompany $changeCompany) {}

    /**
     * @throws ValidationException when the player does not exist or already works there, or the company is closed
     */
    public function hire(User $actor, int $companyId, string $username, CompanyRole $role): void
    {
        $this->changeCompany->handle($companyId, function (Company $company) use ($actor, $username, $role): bool {
            $player = ChangePlot::player($username, 'employeeName');
            if ($player->uuid === $company->owner_player_uuid) {
                throw ValidationException::withMessages(['employeeName' => __('dashboard.companies.already_owner')]);
            }
            if ($this->role($company, $player->uuid) !== null) {
                throw ValidationException::withMessages(['employeeName' => __('dashboard.companies.already_employee')]);
            }

            $company->employees()->attach($player->uuid, ['role' => $role->value]);
            ChangeCompany::record($actor, $company, CompanyAction::Hired, $player->uuid, $role);

            return true;
        });
    }

    /** Also takes the player off the plots of the company. Returns false when they did not work there. */
    public function fire(User $actor, int $companyId, string $playerUuid): bool
    {
        return $this->changeCompany->handle($companyId, function (Company $company) use ($actor, $playerUuid): bool {
            $role = $this->role($company, $playerUuid);
            if ($role === null) {
                return false;
            }

            $company->employees()->detach($playerUuid);
            ChangeCompany::removeFromPlots($company, $playerUuid);
            ChangeCompany::record($actor, $company, CompanyAction::Fired, $playerUuid, $role);

            return true;
        });
    }

    /** Returns false when the player does not work there or already has the role. */
    public function setRole(User $actor, int $companyId, string $playerUuid, CompanyRole $role): bool
    {
        return $this->changeCompany->handle($companyId, function (Company $company) use ($actor, $playerUuid, $role): bool {
            $current = $this->role($company, $playerUuid);
            if ($current === null || $current === $role) {
                return false;
            }

            $company->employees()->updateExistingPivot($playerUuid, ['role' => $role->value]);
            ChangeCompany::record($actor, $company, CompanyAction::RoleChanged, $playerUuid, $role);

            return true;
        });
    }

    private function role(Company $company, string $playerUuid): ?CompanyRole
    {
        $role = $company->employees()->where('players.uuid', $playerUuid)->value('company_employees.role');

        return $role === null ? null : CompanyRole::from($role);
    }
}

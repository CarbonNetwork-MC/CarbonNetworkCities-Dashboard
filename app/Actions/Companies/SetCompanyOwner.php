<?php

namespace App\Actions\Companies;

use App\Actions\World\ChangePlot;
use App\Enums\CompanyAction;
use App\Models\Company;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class SetCompanyOwner
{
    public function __construct(private readonly ChangeCompany $changeCompany) {}

    /**
     * Gives the company to another player, who is no longer an employee then. The old owner leaves its plots, and the
     * company leaves its holding. Returns false when the player already owns it.
     *
     * @throws ValidationException when the player does not exist or the company is closed
     */
    public function handle(User $actor, int $companyId, string $username): bool
    {
        return $this->changeCompany->handle($companyId, function (Company $company) use ($actor, $username): bool {
            $player = ChangePlot::player($username, 'ownerName');
            $oldOwner = $company->owner_player_uuid;
            if ($player->uuid === $oldOwner) {
                return false;
            }

            $company->employees()->detach($player->uuid);
            $company->update(['owner_player_uuid' => $player->uuid]);
            if ($oldOwner !== null) {
                ChangeCompany::removeFromPlots($company, $oldOwner);
            }
            ChangeHolding::release($actor, $company);
            ChangeCompany::record($actor, $company, CompanyAction::OwnerChanged, $player->uuid);

            return true;
        });
    }
}

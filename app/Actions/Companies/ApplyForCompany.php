<?php

namespace App\Actions\Companies;

use App\Models\Company;
use App\Models\CompanyApplication;
use App\Models\CompanyType;
use App\Models\Player;
use App\Models\Plot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyForCompany
{
    /**
     * Asks the municipality for a company on a plot of the player. A player has at most one open application.
     *
     * @throws ValidationException when the type, plot or name cannot be used, or there is an open application
     */
    public function handle(Player $player, string $name, int $typeId, int $plotId, string $motivation): CompanyApplication
    {
        return DB::transaction(function () use ($player, $name, $typeId, $plotId, $motivation): CompanyApplication {
            // Waits for another application of the same player.
            Player::query()->whereKey($player->uuid)->lockForUpdate()->firstOrFail();
            if ($player->companyApplications()->open()->lockForUpdate()->first() !== null) {
                throw ValidationException::withMessages(['application' => __('dashboard.applications.already_open')]);
            }
            $type = CompanyType::query()->where('is_requestable', true)->find($typeId)
                ?? throw ValidationException::withMessages(['type' => __('dashboard.applications.type_unavailable')]);
            $plot = Plot::query()->find($plotId)
                ?? throw ValidationException::withMessages(['plot' => __('dashboard.types.plot_not_found')]);
            RegisterCompany::checkOwner($plot, $player);
            RegisterCompany::checkPlotType($plot, $type);
            ChangeHolding::checkOwner($type, $player);
            // Two open applications can still get the same name at the same moment. The one who pays first gets it.
            if (Company::query()->where('name', $name)->exists() || CompanyApplication::query()->open()->where('name', $name)->exists()) {
                throw ValidationException::withMessages(['name' => __('dashboard.companies.name_taken')]);
            }

            return $player->companyApplications()->create([
                'company_type_id' => $type->id, 'plot_id' => $plot->id, 'name' => $name,
                'motivation' => $motivation, 'fee' => $type->fee,
            ]);
        });
    }
}

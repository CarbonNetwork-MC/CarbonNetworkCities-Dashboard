<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\Company;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/** Changes who owns a plot. The members stay, as in the game. */
class SetPlotOwner
{
    public function __construct(private readonly ChangePlot $changePlot) {}

    /**
     * Gives the plot to a player. Returns false when they already own it.
     *
     * @throws ValidationException when the player does not exist
     */
    public function toPlayer(User $actor, int $plotId, string $username): bool
    {
        return $this->changePlot->handle($plotId, function (Plot $plot) use ($actor, $username): bool {
            $player = ChangePlot::player($username, 'ownerName');
            // An owner is never a member as well.
            $plot->members()->detach($player->uuid);

            return $this->save($actor, $plot, $player->uuid, null);
        });
    }

    /**
     * Gives the plot to a company. Returns false when it already owns the plot.
     *
     * @throws ValidationException when the company does not exist or is closed
     */
    public function toCompany(User $actor, int $plotId, int $companyId): bool
    {
        return $this->changePlot->handle($plotId, function (Plot $plot) use ($actor, $companyId): bool {
            // The lock prevents that the company closes at the same time.
            $company = Company::query()->whereNull('closed_at')->lockForUpdate()->find($companyId)
                ?? throw ValidationException::withMessages(['company' => __('dashboard.world.plots.company_not_found')]);

            return $this->save($actor, $plot, null, $company->id);
        });
    }

    /** Leaves the plot without an owner. Returns false when it had none. */
    public function remove(User $actor, int $plotId): bool
    {
        return $this->changePlot->handle(
            $plotId, fn (Plot $plot): bool => $this->save($actor, $plot, null, null),
        );
    }

    /** Always writes both kinds of owner, so a plot never has two. */
    private function save(User $actor, Plot $plot, ?string $playerUuid, ?int $companyId): bool
    {
        $removed = $playerUuid === null && $companyId === null;

        return ChangeWorld::save(
            $actor,
            $removed ? AuditAction::PlotOwnerRemoved : AuditAction::PlotOwnerSet,
            $plot->fill(['owner_player_uuid' => $playerUuid, 'owner_company_id' => $companyId]),
            $removed ? $plot->getOriginal('owner_player_uuid') : $playerUuid,
        ) !== null;
    }
}

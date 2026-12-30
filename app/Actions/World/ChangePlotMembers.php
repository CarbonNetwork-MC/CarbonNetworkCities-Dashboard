<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\Plot;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

class ChangePlotMembers
{
    public function __construct(private readonly ChangePlot $changePlot) {}

    /**
     * Adds a member to a plot.
     *
     * @throws ValidationException when the player does not exist, owns the plot or is already a member
     */
    public function add(User $actor, int $plotId, string $username): void
    {
        $this->changePlot->handle($plotId, function (Plot $plot) use ($actor, $username): bool {
            $player = ChangePlot::player($username, 'memberName');
            $error = match (true) {
                $player->uuid === $plot->owner_player_uuid => 'already_owner',
                $plot->members()->whereKey($player->uuid)->exists() => 'already_member',
                default => null,
            };
            if ($error !== null) {
                throw ValidationException::withMessages(['memberName' => __("dashboard.world.plots.{$error}")]);
            }

            $plot->members()->attach($player->uuid);
            StaffAudit::record(
                $actor, AuditAction::PlotMemberAdded, $plot,
                after: self::values($plot, $player->uuid), playerUuid: $player->uuid,
            );

            return true;
        });
    }

    /** Removes a member. The database also removes them from the locks. Returns false when they are not a member. */
    public function remove(User $actor, int $plotId, string $playerUuid): bool
    {
        return $this->changePlot->handle($plotId, function (Plot $plot) use ($actor, $playerUuid): bool {
            if ($plot->members()->detach($playerUuid) === 0) {
                return false;
            }
            StaffAudit::record(
                $actor, AuditAction::PlotMemberRemoved, $plot,
                before: self::values($plot, $playerUuid), playerUuid: $playerUuid,
            );

            return true;
        });
    }

    /** @return array<string, mixed> */
    private static function values(Plot $plot, string $playerUuid): array
    {
        return ['plot_id' => $plot->id, 'player_uuid' => $playerUuid];
    }
}

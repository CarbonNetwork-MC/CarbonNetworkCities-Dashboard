<?php

namespace App\Actions\Progression;

use App\Actions\Players\ChangePlayer;
use App\Enums\AuditAction;
use App\Enums\Profession;
use App\Models\Player;
use App\Models\PlayerProgression;
use App\Models\User;
use App\Support\ProgressionRules;
use App\Support\StaffAudit;

/** Changes the progression of a player, also while they play. Cities adds what they gained since the last save. */
class ChangePlayerProgression
{
    public const MAX_EXPERIENCE = 10_000_000;

    public function __construct(private readonly ChangePlayer $changePlayer) {}

    /**
     * Gives experience, or takes it with a negative amount. Upgrades are reset when the player spent more points than
     * the new level gives.
     *
     * @return bool false when there was nothing to take
     */
    public function addExperience(User $actor, Player $player, Profession $profession, int $amount): bool
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $profession, $amount): int {
            $player->progressions()->firstOrCreate(['profession' => $profession]);
            /** @var PlayerProgression $progression */
            $progression = $player->progressions()->where('profession', $profession)->lockForUpdate()->firstOrFail();
            $before = (float) $progression->experience;
            $after = max(0.0, $before + $amount);
            if ($after === $before) {
                return 0;
            }

            $progression->update(['experience' => number_format($after, 2, '.', '')]);
            StaffAudit::record(
                $actor, $amount > 0 ? AuditAction::PlayerExperienceGiven : AuditAction::PlayerExperienceTaken, $player,
                after: ['profession' => $profession->value, 'experience' => round(abs($after - $before), 2)],
                playerUuid: $player->uuid,
            );
            $rules = ProgressionRules::current();
            $ranks = $player->progressionUpgrades()->where('profession', $profession)->pluck('rank', 'upgrade')->all();
            if ($amount < 0 && $rules !== null && $rules->spentPoints($ranks) > $rules->pointsAt($rules->levelAt($after))) {
                $this->removeUpgrades($actor, $player, $profession);
            }

            return 1;
        }) > 0;
    }

    /** Gives the points of a profession back for free. Returns false when the player has no upgrades. */
    public function resetUpgrades(User $actor, Player $player, Profession $profession): bool
    {
        return $this->changePlayer->handle(
            $player, fn (Player $player): int => $this->removeUpgrades($actor, $player, $profession),
        ) > 0;
    }

    /** Changes the active profession for free. Returns false when the player already has it. */
    public function setProfession(User $actor, Player $player, Profession $profession): bool
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $profession): int {
            $state = $player->professionState()->firstOrNew();
            $before = $state->active_profession;
            if ($before === $profession) {
                return 0;
            }

            $state->fill(['active_profession' => $profession])->save();
            StaffAudit::record(
                $actor, AuditAction::PlayerProfessionSet, $player,
                ['profession' => $before?->value], ['profession' => $profession->value], $player->uuid,
            );

            return 1;
        }) > 0;
    }

    private function removeUpgrades(User $actor, Player $player, Profession $profession): int
    {
        $upgrades = $player->progressionUpgrades()->where('profession', $profession);
        $ranks = $upgrades->clone()->orderBy('id')->pluck('rank', 'upgrade')->all();
        if ($ranks === []) {
            return 0;
        }

        $upgrades->delete();
        StaffAudit::record(
            $actor, AuditAction::PlayerUpgradesReset, $player,
            before: [...$ranks, 'profession' => $profession->value], playerUuid: $player->uuid,
        );

        return count($ranks);
    }
}

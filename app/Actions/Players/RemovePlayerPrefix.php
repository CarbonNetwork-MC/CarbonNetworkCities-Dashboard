<?php

namespace App\Actions\Players;

use App\Enums\AuditAction;
use App\Models\Player;
use App\Models\User;
use App\Support\StaffAudit;

class RemovePlayerPrefix
{
    public function __construct(private readonly ChangePlayer $changePlayer) {}

    /** Takes a prefix from the player. Returns false when they do not have it. */
    public function handle(User $actor, Player $player, int $prefixId): bool
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $prefixId): int {
            $prefix = $player->prefixes()->whereKey($prefixId)->first();
            if ($prefix === null) {
                return 0;
            }

            $prefix->delete();
            StaffAudit::record(
                $actor, AuditAction::PlayerPrefixRemoved, $player,
                before: $prefix->auditValues(), playerUuid: $player->uuid,
            );

            return 1;
        }) > 0;
    }
}

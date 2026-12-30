<?php

namespace App\Actions\Players;

use App\Enums\AuditAction;
use App\Models\Player;
use App\Models\User;
use App\Support\StaffAudit;

class AddPlayerPrefix
{
    public const MAX_LENGTH = 32;

    /** The same rule as PrefixService in Cities. Tags would change the look of menus and messages. */
    public const PATTERN = '/^[^<>\\\\§\p{Cc}]+$/u';

    public function __construct(private readonly ChangePlayer $changePlayer) {}

    /** Gives the player a prefix, which they can select themselves. Returns false when they already have it. */
    public function handle(User $actor, Player $player, string $prefix): bool
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $prefix): int {
            if ($player->prefixes()->where('prefix', $prefix)->exists()) {
                return 0;
            }

            $added = $player->prefixes()->create(['prefix' => $prefix, 'selected' => false]);
            StaffAudit::record(
                $actor, AuditAction::PlayerPrefixAdded, $player,
                after: $added->auditValues(), playerUuid: $player->uuid,
            );

            return 1;
        }) > 0;
    }
}

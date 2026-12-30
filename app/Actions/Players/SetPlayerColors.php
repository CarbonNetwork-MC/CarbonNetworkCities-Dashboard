<?php

namespace App\Actions\Players;

use App\Enums\AuditAction;
use App\Enums\ChatColorType;
use App\Models\ChatColor;
use App\Models\Player;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Collection;

class SetPlayerColors
{
    public function __construct(private readonly ChangePlayer $changePlayer) {}

    /**
     * Gives the player the colors that they do not have yet, or takes the ones that they have. Each one is recorded, like
     * in Cities. Returns how many changed.
     *
     * @param  Collection<int, ChatColor>  $colors
     */
    public function handle(User $actor, Player $player, ChatColorType $type, Collection $colors, bool $give): int
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $type, $colors, $give): int {
            $owned = $player->chatColors()->where('type', $type->value)->get()->keyBy('color_id');
            $changed = 0;
            foreach ($colors as $color) {
                $current = $owned->get($color->id);
                if ($give === ($current !== null)) {
                    continue;
                }

                if ($current === null) {
                    $added = $player->chatColors()
                        ->create(['color_id' => $color->id, 'type' => $type->value, 'selected' => false]);
                    $after = [...$added->auditValues(), 'color' => $color->name];
                    StaffAudit::record(
                        $actor, AuditAction::PlayerColorAdded, $player, after: $after, playerUuid: $player->uuid,
                    );
                } else {
                    $current->delete();
                    $before = [...$current->auditValues(), 'color' => $color->name];
                    StaffAudit::record(
                        $actor, AuditAction::PlayerColorRemoved, $player, before: $before, playerUuid: $player->uuid,
                    );
                }
                $changed++;
            }

            return $changed;
        });
    }
}

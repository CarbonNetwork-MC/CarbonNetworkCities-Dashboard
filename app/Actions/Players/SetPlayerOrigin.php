<?php

namespace App\Actions\Players;

use App\Enums\AuditAction;
use App\Models\Country;
use App\Models\Language;
use App\Models\Player;
use App\Models\User;
use App\Support\StaffAudit;

class SetPlayerOrigin
{
    public function __construct(private readonly ChangePlayer $changePlayer) {}

    /** Changes the country and language of a player. Returns false when both were already set. */
    public function handle(User $actor, Player $player, Country $country, Language $language): bool
    {
        return $this->changePlayer->handle($player, function (Player $player) use ($actor, $country, $language): int {
            $changed = 0;
            foreach ([
                'country_id' => [$country->id, AuditAction::PlayerCountrySet],
                'language_id' => [$language->id, AuditAction::PlayerLanguageSet],
            ] as $column => [$id, $action]) {
                $before = $player->{$column};
                if ($before === $id) {
                    continue;
                }

                $player->update([$column => $id]);
                StaffAudit::record($actor, $action, $player, [$column => $before], [$column => $id], $player->uuid);
                $changed++;
            }

            return $changed;
        }) > 0;
    }
}

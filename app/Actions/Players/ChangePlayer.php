<?php

namespace App\Actions\Players;

use App\Models\Player;
use App\Services\CitiesEvents;
use Closure;
use Illuminate\Support\Facades\DB;

/** Runs a change of a player and lets Cities load an online player again. */
class ChangePlayer
{
    /** PlayerChangedHandler in Cities listens to the same type. */
    private const EVENT_TYPE = 'PLAYER_CHANGED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  Closure(Player): int  $change  gets the current player and returns how many things it changed
     */
    public function handle(Player $player, Closure $change): int
    {
        // Cities locks the same row for `/modify`, so changes of one player run one after the other.
        $changed = DB::transaction(
            fn (): int => $change(Player::query()->whereKey($player->uuid)->lockForUpdate()->firstOrFail()),
        );
        if ($changed > 0) {
            $this->citiesEvents->send(self::EVENT_TYPE, $player->uuid);
        }

        return $changed;
    }
}

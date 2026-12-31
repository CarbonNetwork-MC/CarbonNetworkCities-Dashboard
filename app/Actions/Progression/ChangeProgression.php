<?php

namespace App\Actions\Progression;

use App\Services\CitiesEvents;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Runs a change of the mines, sell prices or rules of professions and lets every Cities server load them again. */
class ChangeProgression
{
    /** MinesInvalidationHandler in Cities listens to the same type. It also loads the ores. */
    public const MINES = 'MINES_CHANGED';

    /** TradersInvalidationHandler in Cities listens to the same type. */
    public const PRICES = 'TRADERS_CHANGED';

    /** ProgressionSettingsInvalidationHandler in Cities listens to the same type. */
    public const RULES = 'PROGRESSION_SETTINGS_CHANGED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  self::MINES|self::PRICES|self::RULES  $eventType
     * @param  Closure(): ?Model  $change  returns the changed row, or null when nothing changed
     */
    public function handle(string $eventType, Closure $change): bool
    {
        $changed = DB::transaction($change, attempts: 3);
        if ($changed === null) {
            return false;
        }
        $this->citiesEvents->send($eventType, $changed->getKey());

        return true;
    }
}

<?php

namespace App\Actions\Lists;

use App\Services\CitiesEvents;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Runs a change of a chat color or country and lets every Cities server load the lists again. */
class ChangeLists
{
    /** ListsChangedHandler in Cities listens to the same type. */
    private const EVENT_TYPE = 'LISTS_CHANGED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  Closure(): ?Model  $change  returns the changed row, or null when nothing changed
     */
    public function handle(Closure $change): bool
    {
        $changed = DB::transaction($change);
        if ($changed === null) {
            return false;
        }
        $this->citiesEvents->send(self::EVENT_TYPE, $changed->getKey());

        return true;
    }
}

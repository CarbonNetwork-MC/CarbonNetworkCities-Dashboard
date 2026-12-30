<?php

namespace App\Actions\Items;

use App\Services\CitiesEvents;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/** Runs a change of an item or category and lets every Cities server load the catalog again. */
class ChangeItems
{
    /** ItemsInvalidationHandler in Cities listens to the same type. */
    private const EVENT_TYPE = 'ITEMS_CHANGED';

    /** The part after `carbonnetwork:` of an item, and the whole key of a category. */
    public const KEY_PATTERN = '/^[a-z0-9_]+$/D';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @template TModel of Model
     *
     * @param  Closure(): ?TModel  $change  returns the changed row, or null when nothing changed
     * @return TModel|null
     */
    public function handle(Closure $change): ?Model
    {
        $changed = DB::transaction($change, attempts: 3);
        if ($changed !== null) {
            $this->citiesEvents->send(self::EVENT_TYPE, $changed->getKey());
        }

        return $changed;
    }
}

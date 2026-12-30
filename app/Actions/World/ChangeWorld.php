<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\City;
use App\Models\Plot;
use App\Models\Region;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\StaffAudit;
use Closure;
use Illuminate\Support\Facades\DB;

/** Runs a change of a city, region or plot and lets every Cities server load them again. */
class ChangeWorld
{
    /** RegionsInvalidationHandler in Cities listens to the same type. It also loads the cities. */
    public const REGIONS = 'REGIONS_CHANGED';

    /** PlotsInvalidationHandler in Cities listens to the same type. */
    public const PLOTS = 'PLOTS_CHANGED';

    /** The same rules as RegionNames in Cities. */
    public const NAME_PATTERN = '/^[a-z0-9_-]+$/D';

    public const DISPLAY_NAME_PATTERN = '/^[^<>\\\\\p{Cc}]+$/Du';

    public const MAX_NAME_LENGTH = 50;

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  self::REGIONS|self::PLOTS  $eventType
     * @param  Closure(): (City|Region|Plot|null)  $change  returns the changed row, or null when nothing changed
     */
    public function handle(string $eventType, Closure $change): bool
    {
        $changed = DB::transaction($change);
        if ($changed === null) {
            return false;
        }
        $this->citiesEvents->send($eventType, $changed->getKey());

        return true;
    }

    /** Saves the row and records only the columns that changed. Returns null when there are none. */
    public static function save(
        User $actor, AuditAction $action, City|Region|Plot $row, ?string $playerUuid = null,
    ): City|Region|Plot|null {
        if (! $row->isDirty()) {
            return null;
        }

        $changed = array_keys($row->getDirty());
        $before = array_intersect_key($row->getRawOriginal(), array_flip($changed));
        $row->save();
        StaffAudit::record($actor, $action, $row, $before, $row->only($changed), $playerUuid);

        return $row;
    }

    /** Deletes the row and records what it was. */
    public static function delete(User $actor, AuditAction $action, City|Region|Plot $row): City|Region|Plot
    {
        $before = self::values($row);
        $row->delete();
        StaffAudit::record($actor, $action, $row, before: $before);

        return $row;
    }

    /** @return array<string, mixed> */
    public static function values(City|Region|Plot $row): array
    {
        return collect($row->attributesToArray())->except(['created_at', 'updated_at'])->all();
    }
}

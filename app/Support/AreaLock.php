<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The database lock for adding or moving regions and plots. The database cannot refuse an overlap itself, so every
 * program takes this lock before it checks for one. AreaLock in Cities uses the same name.
 */
class AreaLock
{
    private const NAME = 'cities_regions';

    private const TIMEOUT_SECONDS = 5;

    /**
     * Call it outside a transaction, so others only continue after the change is saved.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     *
     * @throws ValidationException when another server keeps the lock
     */
    public static function run(Closure $work): mixed
    {
        // SQLite has no named locks. It is only used for the tests.
        if (DB::getDriverName() === 'sqlite') {
            return $work();
        }
        if ((int) DB::scalar('SELECT GET_LOCK(?, ?)', [self::NAME, self::TIMEOUT_SECONDS]) !== 1) {
            throw ValidationException::withMessages(['bounds' => __('dashboard.world.busy')]);
        }

        try {
            return $work();
        } finally {
            DB::scalar('SELECT RELEASE_LOCK(?)', [self::NAME]);
        }
    }
}

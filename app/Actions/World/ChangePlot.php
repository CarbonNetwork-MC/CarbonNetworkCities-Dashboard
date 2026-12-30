<?php

namespace App\Actions\World;

use App\Models\Player;
use App\Models\Plot;
use Closure;
use Illuminate\Validation\ValidationException;

/** Runs a change of one plot. */
class ChangePlot
{
    public function __construct(private readonly ChangeWorld $changeWorld) {}

    /**
     * @param  Closure(Plot): bool  $change  gets the current plot and returns whether it changed something
     */
    public function handle(int $plotId, Closure $change): bool
    {
        return $this->changeWorld->handle(ChangeWorld::PLOTS, function () use ($plotId, $change): ?Plot {
            // Cities locks the same row, so changes of one plot run one after the other.
            $plot = Plot::query()->lockForUpdate()->findOrFail($plotId);

            return $change($plot) ? $plot : null;
        });
    }

    /**
     * Usernames are not unique, because an old name can be taken by someone else. The last one to join has it now.
     *
     * @param  string  $field  the field of the form that gets the error
     *
     * @throws ValidationException when nobody has the name
     */
    public static function player(string $username, string $field): Player
    {
        return Player::query()->where('username', $username)->orderByDesc('last_login')->first()
            ?? throw ValidationException::withMessages([$field => __('dashboard.world.plots.player_not_found')]);
    }
}

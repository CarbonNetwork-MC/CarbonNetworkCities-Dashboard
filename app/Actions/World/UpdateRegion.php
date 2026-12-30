<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\Plot;
use App\Models\Region;
use App\Models\User;
use App\Support\AreaLock;
use App\Support\BlockBounds;
use Illuminate\Validation\ValidationException;

class UpdateRegion
{
    public function __construct(private readonly ChangeWorld $changeWorld) {}

    /**
     * Changes the display name, city and borders. The name stays, because staff use it in commands.
     *
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the region overlaps another one or no longer holds all its plots
     */
    public function handle(User $actor, int $regionId, string $displayName, int $cityId, BlockBounds $bounds): bool
    {
        return AreaLock::run(fn (): bool => $this->changeWorld->handle(
            ChangeWorld::REGIONS,
            function () use ($actor, $regionId, $displayName, $cityId, $bounds): ?Region {
                $region = Region::query()->lockForUpdate()->findOrFail($regionId);
                $region->fill($bounds->columns());
                if ($region->isDirty()) {
                    $this->check($region, $bounds);
                }
                $region->fill(['display_name' => $displayName, 'city_id' => $cityId]);

                return ChangeWorld::save($actor, AuditAction::RegionChanged, $region) === null ? null : $region;
            },
        ));
    }

    private function check(Region $region, BlockBounds $bounds): void
    {
        $overlapping = $bounds->overlapping(Region::query()->whereKeyNot($region->id))->orderBy('name')->first();
        if ($overlapping !== null) {
            throw ValidationException::withMessages([
                'bounds' => __('dashboard.world.regions.overlaps', ['region' => $overlapping->display_name]),
            ]);
        }

        $outside = $region->plots()->orderBy('code')->get()
            ->first(fn (Plot $plot): bool => ! $bounds->encloses(BlockBounds::of($plot)));
        if ($outside !== null) {
            throw ValidationException::withMessages([
                'bounds' => __('dashboard.world.regions.plot_outside', ['plot' => $outside->code]),
            ]);
        }
    }
}

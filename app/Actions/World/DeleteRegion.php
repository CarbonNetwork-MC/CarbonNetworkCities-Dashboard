<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\Region;
use App\Models\User;

class DeleteRegion
{
    public function __construct(private readonly ChangeWorld $changeWorld) {}

    /** Returns false when the region still has plots. */
    public function handle(User $actor, int $regionId): bool
    {
        return $this->changeWorld->handle(ChangeWorld::REGIONS, function () use ($actor, $regionId): ?Region {
            // The lock also stops others from adding a plot until the region is deleted.
            $region = Region::query()->lockForUpdate()->findOrFail($regionId);
            if ($region->plots()->exists()) {
                return null;
            }
            ChangeWorld::delete($actor, AuditAction::RegionDeleted, $region);

            return $region;
        });
    }
}

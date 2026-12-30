<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\City;
use App\Models\User;

class DeleteCity
{
    public function __construct(private readonly ChangeWorld $changeWorld) {}

    /** Returns false when the city still has regions. */
    public function handle(User $actor, int $cityId): bool
    {
        return $this->changeWorld->handle(ChangeWorld::REGIONS, function () use ($actor, $cityId): ?City {
            // The lock also stops others from adding a region until the city is deleted.
            $city = City::query()->lockForUpdate()->findOrFail($cityId);
            if ($city->regions()->exists()) {
                return null;
            }
            ChangeWorld::delete($actor, AuditAction::CityDeleted, $city);

            return $city;
        });
    }
}

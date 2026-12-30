<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\City;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class SaveCity
{
    public function __construct(private readonly ChangeWorld $changeWorld) {}

    /**
     * Creates a city, or changes one. The name stays, because staff use it in commands.
     *
     * @param  int|null  $cityId  null for a new city
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the name is in use
     */
    public function handle(User $actor, ?int $cityId, string $name, string $displayName, int $countryId): bool
    {
        try {
            return $this->changeWorld->handle(
                ChangeWorld::REGIONS,
                function () use ($actor, $cityId, $name, $displayName, $countryId): ?City {
                    $values = ['display_name' => $displayName, 'country_id' => $countryId];
                    if ($cityId !== null) {
                        $city = City::query()->lockForUpdate()->findOrFail($cityId)->fill($values);

                        return ChangeWorld::save($actor, AuditAction::CityChanged, $city) === null ? null : $city;
                    }

                    $city = City::query()->create(['name' => $name, ...$values]);
                    StaffAudit::record($actor, AuditAction::CityCreated, $city, after: ChangeWorld::values($city));

                    return $city;
                },
            );
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => __('dashboard.world.name_taken')]);
        }
    }
}

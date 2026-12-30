<?php

namespace App\Actions\Lists;

use App\Enums\AuditAction;
use App\Models\Country;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Auth\Access\AuthorizationException;

class DeleteCountry
{
    public function __construct(private readonly ChangeLists $changeLists) {}

    /**
     * Deletes a country. Returns false when a player or city uses it.
     *
     * @throws AuthorizationException when it is a standard country
     */
    public function handle(User $actor, int $countryId): bool
    {
        return $this->changeLists->handle(function () use ($actor, $countryId): ?Country {
            // The lock also stops others from choosing the country until it is deleted.
            $country = Country::query()->lockForUpdate()->findOrFail($countryId);
            throw_if($country->isStandard(), AuthorizationException::class);
            if ($country->isInUse()) {
                return null;
            }

            $country->delete();
            StaffAudit::record($actor, AuditAction::CountryRemoved, $country, before: $country->auditValues());

            return $country;
        });
    }
}

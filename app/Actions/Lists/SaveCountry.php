<?php

namespace App\Actions\Lists;

use App\Enums\AuditAction;
use App\Models\Country;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveCountry
{
    /** The icons of a resource pack are in this range. Cities shows no flag for another code. */
    public const FLAG_PATTERN = '/^\\\\u(e[0-9a-f]{3}|f[0-8][0-9a-f]{2})$/i';

    public function __construct(private readonly ChangeLists $changeLists) {}

    /**
     * Creates a country, or changes one. The code of a standard country stays, because the seeder finds it by that code.
     *
     * @param  int|null  $countryId  null for a new country
     * @param  int<1, 255>  $deliveryDays  how long an order from another country takes
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the name or code is in use
     */
    public function handle(
        User $actor, ?int $countryId, string $name, string $iso, string $flagCode, ?int $headId,
        int $deliveryDays,
    ): bool {
        return $this->changeLists->handle(function () use ($actor, $countryId, $name, $iso, $flagCode, $headId, $deliveryDays): ?Country {
            // Locks the whole list, so two new countries cannot get the same name or code.
            $countries = Country::query()->lockForUpdate()->get();
            $country = $countryId === null ? new Country : $countries->findOrFail($countryId);
            $iso = $country->isStandard() ? $country->iso : Str::upper($iso);
            $others = $countries->where('id', '!==', $country->id);
            if ($others->contains(fn (Country $other): bool => Str::lower($other->name) === Str::lower($name))) {
                throw ValidationException::withMessages(['name' => __('dashboard.lists.name_taken')]);
            }
            if ($others->contains(fn (Country $other): bool => Str::upper($other->iso) === $iso)) {
                throw ValidationException::withMessages(['iso' => __('dashboard.lists.iso_taken')]);
            }

            $before = $country->exists ? $country->auditValues() : null;
            $country->fill([
                'name' => $name, 'iso' => $iso, 'flag_code' => Str::lower($flagCode), 'headdb_id' => $headId,
                'delivery_days' => $deliveryDays,
            ]);
            if (! $country->isDirty()) {
                return null;
            }

            $country->save();
            $after = $country->auditValues();
            StaffAudit::record(
                $actor, $before === null ? AuditAction::CountryAdded : AuditAction::CountryChanged, $country,
                before: $before === null ? null : array_diff_assoc($before, $after),
                after: $before === null ? $after : array_diff_assoc($after, $before),
            );

            return $country;
        });
    }
}

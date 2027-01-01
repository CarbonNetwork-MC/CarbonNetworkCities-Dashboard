<?php

namespace App\Actions\Companies;

use App\Enums\AuditAction;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Country;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetCompanyType
{
    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * Changes the type and country of a company. Its products and open orders stay, also when they do not fit the new
     * type. Returns false when nothing changed.
     *
     * @throws ValidationException when the company is closed or the country already has its only company of this type
     */
    public function handle(User $actor, int $companyId, int $typeId, int $countryId): bool
    {
        $changed = DB::transaction(function () use ($actor, $companyId, $typeId, $countryId): bool {
            // RegisterCompany also locks the type before a company.
            $type = CompanyType::query()->lockForUpdate()->findOrFail($typeId);
            $company = ChangeCompany::lock($companyId);
            $before = self::values($company);
            $company->fill(['company_type_id' => $type->id, 'country_id' => Country::query()->findOrFail($countryId)->id]);
            if (! $company->isDirty()) {
                return false;
            }
            RegisterCompany::checkCountry($type, $countryId, $company->id);

            $company->save();
            StaffAudit::record($actor, AuditAction::CompanyTypeSet, $company, $before, self::values($company->refresh()));

            return true;
        });
        if ($changed) {
            $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $companyId);
        }

        return $changed;
    }

    /** @return array{type: string|null, country: string|null} */
    private static function values(Company $company): array
    {
        return ['type' => $company->type?->code, 'country' => $company->country?->name];
    }
}

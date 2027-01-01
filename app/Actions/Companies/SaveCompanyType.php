<?php

namespace App\Actions\Companies;

use App\Enums\AuditAction;
use App\Enums\CompanyFunction;
use App\Models\CompanyType;
use App\Models\User;
use App\Services\CitiesEvents;
use App\Support\StaffAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveCompanyType
{
    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * Creates a type for regular companies, or changes any type. The code and function never change.
     *
     * @param  int|null  $typeId  null for a new type
     * @param  array{name: string, fee: string, is_requestable: bool, sells_everything: bool, plot_types: list<string>}  $values
     * @param  list<int>  $categoryIds
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the code is in use
     */
    public function handle(User $actor, ?int $typeId, string $code, array $values, array $categoryIds): bool
    {
        $type = DB::transaction(function () use ($actor, $typeId, $code, $values, $categoryIds): ?CompanyType {
            // Locks every type, so two new types cannot get the same code.
            $types = CompanyType::query()->lockForUpdate()->get();
            $type = $typeId === null
                ? new CompanyType(['code' => $code, 'function' => CompanyFunction::Regular])
                : $types->findOrFail($typeId);
            if ($typeId === null && $types->contains('code', $code)) {
                throw ValidationException::withMessages(['code' => __('dashboard.types.code_taken')]);
            }

            $before = $type->exists ? $type->auditValues() : null;
            $type->fill($values);
            // Only staff register the others.
            $type->is_requestable = $type->is_requestable && $type->function === CompanyFunction::Regular;
            $type->save();
            $type->categories()->sync($categoryIds);
            $after = $type->refresh()->auditValues();
            if ($before === $after) {
                return null;
            }
            StaffAudit::record(
                $actor, $before === null ? AuditAction::CompanyTypeCreated : AuditAction::CompanyTypeChanged, $type,
                $before, $after,
            );

            return $type;
        });
        // Cities also loads the codes of the types with this event.
        if ($type !== null) {
            $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $type->id);
        }

        return $type !== null;
    }
}

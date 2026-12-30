<?php

namespace App\Actions\Companies;

use App\Enums\CompanyAction;
use App\Enums\CompanyRole;
use App\Models\Company;
use App\Models\User;
use App\Services\CitiesEvents;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Runs a change of one company, with the same rules as CompaniesRepository in Cities. */
class ChangeCompany
{
    /** CompaniesInvalidationHandler in Cities listens to the same type. It also loads the plots. */
    public const EVENT_TYPE = 'COMPANIES_CHANGED';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @param  Closure(Company): bool  $change  gets the current company and returns whether it changed something
     *
     * @throws ValidationException when the company is closed
     */
    public function handle(int $companyId, Closure $change): bool
    {
        $changed = DB::transaction(fn (): bool => $change(self::lock($companyId)));
        if ($changed) {
            $this->citiesEvents->send(self::EVENT_TYPE, $companyId);
        }

        return $changed;
    }

    /**
     * Cities locks the same row, so changes of one company run one after the other. Call it in a transaction, before
     * reading anything else.
     *
     * @throws ValidationException when the company is closed
     */
    public static function lock(int $companyId): Company
    {
        $company = Company::query()->lockForUpdate()->findOrFail($companyId);
        if ($company->closed_at !== null) {
            throw ValidationException::withMessages(['company' => __('dashboard.companies.is_closed')]);
        }

        return $company;
    }

    /** The logs page shows this history, so these changes are not in the audit log as well. */
    public static function record(
        User $actor, Company $company, CompanyAction $action, ?string $playerUuid = null, ?CompanyRole $role = null,
    ): void {
        $company->history()->create([
            'action' => $action,
            'player_uuid' => $playerUuid,
            'role' => $role,
            'actor_player_uuid' => $actor->accountLink?->player_uuid,
        ]);
    }

    /** The database also takes a removed member off the locks of the plot. */
    public static function removeFromPlots(Company $company, string $playerUuid): void
    {
        DB::table('plot_members')->whereIn('plot_id', $company->plots()->select('id'))
            ->where('player_uuid', $playerUuid)->delete();
    }
}

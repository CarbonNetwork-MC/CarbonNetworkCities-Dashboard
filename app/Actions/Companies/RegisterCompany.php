<?php

namespace App\Actions\Companies;

use App\Actions\World\ChangePlot;
use App\Actions\World\ChangeWorld;
use App\Enums\AuditAction;
use App\Enums\CompanyAction;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Player;
use App\Models\Plot;
use App\Models\User;
use App\Services\CitiesEvents;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterCompany
{
    /** The account that every company has. Cities uses the same name. */
    public const MAIN_ACCOUNT = 'Main';

    /** A name of only digits could be mistaken for a CoC number in the game. */
    public const NAME_RULES = [
        'bail', 'required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH,
        'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN, 'regex:/\p{L}/u',
    ];

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * Lets staff register a company, without an application or payment.
     *
     * @throws ValidationException when the player, type or plot cannot be used or the name is taken
     */
    public function handle(User $actor, string $name, string $ownerName, int $typeId, string $plotCode): Company
    {
        $company = DB::transaction(function () use ($actor, $name, $ownerName, $typeId, $plotCode): Company {
            $plot = Plot::query()->where('code', $plotCode)->lockForUpdate()->first()
                ?? throw ValidationException::withMessages(['plot' => __('dashboard.types.plot_not_found')]);

            return $this->register($actor, $name, ChangePlot::player($ownerName, 'ownerName'), $typeId, $plot);
        });
        $this->tellCities($company);

        return $company;
    }

    /**
     * Makes the company with a new CoC number and its first bank account, and gives it the plot. Call it in a
     * transaction with a locked plot, and call tellCities after the transaction.
     *
     * @throws ValidationException when the type or plot cannot be used, the owner has too few
     *                             companies for a holding, or the name is taken, also by a closed company
     */
    public function register(User $actor, string $name, Player $owner, int $typeId, Plot $plot): Company
    {
        // The lock also makes sure that a country does not get two municipalities.
        $type = CompanyType::query()->lockForUpdate()->findOrFail($typeId);
        if ($plot->owner_player_uuid !== null || $plot->owner_company_id !== null) {
            self::checkOwner($plot, $owner);
        }
        self::checkPlotType($plot, $type);
        ChangeHolding::checkOwner($type, $owner);
        $countryId = $plot->region->city->country_id;
        self::checkCountry($type, $countryId);

        try {
            // A savepoint, because the caller has a transaction.
            $company = DB::transaction(fn (): Company => Company::query()->create([
                'coc_number' => $this->freeNumber(), 'name' => $name, 'owner_player_uuid' => $owner->uuid,
                'company_type_id' => $type->id, 'country_id' => $countryId,
            ]));
        } catch (UniqueConstraintViolationException $exception) {
            // The lock reads the latest rows, also a name that was stored after this transaction started.
            if (Company::query()->where('name', $name)->lockForUpdate()->first() === null) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => __('dashboard.companies.name_taken')]);
        }
        $company->bankAccounts()->create(['name' => self::MAIN_ACCOUNT, 'currency' => 'EUR']);
        ChangeCompany::record($actor, $company, CompanyAction::Registered, $owner->uuid);
        ChangeWorld::save(
            $actor, AuditAction::PlotOwnerSet,
            $plot->fill(['owner_player_uuid' => null, 'owner_company_id' => $company->id]),
        );

        return $company;
    }

    /** Cities loads the plots after this event as well. */
    public function tellCities(Company $company): void
    {
        $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $company->id);
    }

    /** @throws ValidationException when the plot belongs to someone else */
    public static function checkOwner(Plot $plot, Player $owner): void
    {
        if ($plot->owner_player_uuid !== $owner->uuid) {
            throw ValidationException::withMessages(['plot' => __('dashboard.types.plot_not_owned')]);
        }
    }

    /** @throws ValidationException when companies of the type need another kind of plot */
    public static function checkPlotType(Plot $plot, CompanyType $type): void
    {
        if (! $type->fits($plot)) {
            throw ValidationException::withMessages(['plot' => __('dashboard.types.plot_wrong_type')]);
        }
    }

    /**
     * Lock the type first.
     *
     * @throws ValidationException when the country already has the only company it can have of this type
     */
    public static function checkCountry(CompanyType $type, ?int $countryId, ?int $exceptCompanyId = null): void
    {
        // Reads the latest rows, also when the transaction started before another one stored a company.
        $isTaken = $type->function->isUniquePerCountry() && Company::query()->withFunction($type->function)
            ->where('country_id', $countryId)->whereKeyNot($exceptCompanyId)->lockForUpdate()->first() !== null;
        if ($isTaken) {
            throw ValidationException::withMessages(['type' => __('dashboard.types.country_has_one')]);
        }
    }

    private function freeNumber(): string
    {
        do {
            $number = (string) random_int(10_000_000, 99_999_999);
        } while (Company::query()->where('coc_number', $number)->exists());

        return $number;
    }
}

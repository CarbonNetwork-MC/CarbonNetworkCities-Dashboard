<?php

namespace App\Actions\Companies;

use App\Actions\World\ChangePlot;
use App\Enums\CompanyAction;
use App\Models\Company;
use App\Models\User;
use App\Services\CitiesEvents;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterCompany
{
    /** The account that every company has. Cities uses the same name. */
    public const MAIN_ACCOUNT = 'Main';

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * Registers a company with a new CoC number and its first bank account.
     *
     * @throws ValidationException when the player does not exist or the name is taken, also by a closed company
     */
    public function handle(User $actor, string $name, string $ownerName): Company
    {
        $owner = ChangePlot::player($ownerName, 'ownerName');

        try {
            $company = DB::transaction(function () use ($actor, $name, $owner): Company {
                $company = Company::query()->create([
                    'coc_number' => $this->freeNumber(), 'name' => $name, 'owner_player_uuid' => $owner->uuid,
                ]);
                $company->bankAccounts()->create(['name' => self::MAIN_ACCOUNT, 'currency' => 'EUR']);
                ChangeCompany::record($actor, $company, CompanyAction::Registered, $owner->uuid);

                return $company;
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (Company::query()->where('name', $name)->doesntExist()) {
                throw $exception;
            }
            throw ValidationException::withMessages(['name' => __('dashboard.companies.name_taken')]);
        }
        $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $company->id);

        return $company;
    }

    private function freeNumber(): string
    {
        do {
            $number = (string) random_int(10_000_000, 99_999_999);
        } while (Company::query()->where('coc_number', $number)->exists());

        return $number;
    }
}

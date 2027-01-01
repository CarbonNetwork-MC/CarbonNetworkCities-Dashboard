<?php

namespace App\Actions\Companies;

use App\Enums\CompanyAction;
use App\Enums\CompanyFunction;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Player;
use App\Models\User;
use App\Services\CitiesEvents;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Decides which companies are in a holding. Its manager can manage all of them, so only the owner changes this. Always
 * lock the holding before its companies.
 */
class ChangeHolding
{
    /** How many companies a player needs before registering a holding. Cities has the same rule. */
    public const MIN_COMPANIES = 2;

    public function __construct(private readonly CitiesEvents $citiesEvents) {}

    /**
     * @throws AuthorizationException when the player does not own the holding
     * @throws ValidationException when the company has another owner or a holding already, or cannot be in one
     */
    public function add(Player $player, int $holdingId, int $companyId): void
    {
        DB::transaction(function () use ($player, $holdingId, $companyId): void {
            $holding = self::lockHolding($player, $holdingId);
            $company = Company::query()->lockForUpdate()->find($companyId);
            if ($company === null || ! self::available($player)->whereKey($companyId)->exists()) {
                throw ValidationException::withMessages(['companyId' => __('dashboard.holding.unavailable')]);
            }
            $company->update(['holding_company_id' => $holding->id]);
            ChangeCompany::record($player->accountLink->user, $company, CompanyAction::HoldingJoined);
        });
        $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $companyId);
    }

    /** @throws AuthorizationException when the player does not own the holding */
    public function remove(Player $player, int $holdingId, int $companyId): void
    {
        DB::transaction(function () use ($player, $holdingId, $companyId): void {
            $company = self::lockHolding($player, $holdingId)->subsidiaries()->lockForUpdate()->findOrFail($companyId);
            self::leave($player->accountLink->user, $company);
        });
        $this->citiesEvents->send(ChangeCompany::EVENT_TYPE, $companyId);
    }

    /**
     * Takes the company out of its holding, and the companies out of it when it is a holding. Call it with a locked
     * company, when it closes or gets another owner.
     */
    public static function release(User $actor, Company $company): void
    {
        if ($company->holding_company_id !== null) {
            self::leave($actor, $company);
        }
        foreach ($company->subsidiaries()->lockForUpdate()->get() as $subsidiary) {
            self::leave($actor, $subsidiary);
        }
    }

    /** @throws ValidationException when the type is a holding and the player has too few companies for one */
    public static function checkOwner(CompanyType $type, Player $owner): void
    {
        if ($type->function === CompanyFunction::Holding
            && Company::query()->where('owner_player_uuid', $owner->uuid)->canJoinHolding()->count() < self::MIN_COMPANIES) {
            throw ValidationException::withMessages(['type' => __('dashboard.holding.too_few', ['count' => self::MIN_COMPANIES])]);
        }
    }

    /**
     * Finds the companies that the owner can still add to a holding.
     *
     * @return Builder<Company>
     */
    public static function available(Player $owner): Builder
    {
        return Company::query()->where('owner_player_uuid', $owner->uuid)->canJoinHolding()->whereNull('holding_company_id');
    }

    private static function lockHolding(Player $player, int $holdingId): Company
    {
        $holding = ChangeCompany::lock($holdingId);
        throw_if(! $holding->isHolding() || $holding->owner_player_uuid !== $player->uuid, AuthorizationException::class);

        return $holding;
    }

    private static function leave(User $actor, Company $company): void
    {
        $company->update(['holding_company_id' => null]);
        ChangeCompany::record($actor, $company, CompanyAction::HoldingLeft);
    }
}

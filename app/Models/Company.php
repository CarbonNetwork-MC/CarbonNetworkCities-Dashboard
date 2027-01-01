<?php

namespace App\Models;

use App\Enums\CompanyFunction;
use App\Enums\CompanyRole;
use App\Enums\TipScheme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $salary_percentage
 * @property TipScheme $tip_scheme
 * @property string|null $delivery_fee what a wholesaler asks for receiving an order from another country
 */
#[Fillable(['coc_number', 'name', 'owner_player_uuid', 'company_type_id', 'country_id', 'delivery_fee', 'salary_percentage', 'tip_scheme', 'closed_at'])]
class Company extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'salary_percentage' => 'decimal:2',
            'tip_scheme' => TipScheme::class,
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Finds the open companies that the player owns or works at.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function workedAtBy(Builder $query, Player $player): void
    {
        $query->whereNull('closed_at')->where(fn (Builder $query) => $query
            ->where('owner_player_uuid', $player->uuid)
            ->orWhereHas('employees', fn (Builder $query) => $query->whereKey($player->uuid)));
    }

    /**
     * Finds the open companies that the player owns or manages.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function managedBy(Builder $query, Player $player): void
    {
        $query->whereNull('closed_at')->where(fn (Builder $query) => $query
            ->where('owner_player_uuid', $player->uuid)
            ->orWhereHas('employees', fn (Builder $query) => $query->whereKey($player->uuid)
                ->where('company_employees.role', CompanyRole::Manager->value)));
    }

    /**
     * Finds the open companies with a function, such as wholesalers.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function withFunction(Builder $query, CompanyFunction $function): void
    {
        $query->whereNull('closed_at')->whereRelation('type', 'function', $function);
    }

    public function isWholesaler(): bool
    {
        return $this->type?->function === CompanyFunction::Wholesale;
    }

    /** Whether staff can add the item as a product. A company without a type has no limits, as before there were types. */
    public function mayGet(Item $item): bool
    {
        return $this->fitsType($item) && (! $this->isWholesaler() || $this->isSourceOf($item));
    }

    public function fitsType(Item $item): bool
    {
        return $this->type === null || $this->type->sells($item);
    }

    /**
     * Whether the company can add stock by hand. An item that comes from certain countries only enters the economy at a
     * wholesaler in one of them. Every other company must order it.
     */
    public function isSourceOf(Item $item): bool
    {
        return $item->countries->isEmpty()
            || ($this->isWholesaler() && $item->countries->contains('id', $this->country_id));
    }

    /**
     * Finds the wholesalers that can receive an order from a wholesaler for a buyer. They are in the country of the
     * buyer, and the order comes from another country.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function receivesFor(Builder $query, Company $buyer): void
    {
        $query->withFunction(CompanyFunction::Wholesale)->whereNotNull('delivery_fee')
            ->where('country_id', $buyer->country_id)->whereKeyNot($buyer->id);
    }

    /** Whether the two companies are in different countries. Returns false when one of them has no country yet. */
    public function isAbroadFrom(Company $other): bool
    {
        return $this->country_id !== null && $other->country_id !== null && $this->country_id !== $other->country_id;
    }

    /** Returns 'owner', 'manager', 'employee', or null for someone who does not work here. */
    public function roleOf(Player $player): ?string
    {
        return $this->owner_player_uuid === $player->uuid
            ? 'owner'
            : $this->employees->find($player->uuid)?->getRelationValue('pivot')->role;
    }

    /** @return HasMany<PinConsole, $this> */
    public function pinConsoles(): HasMany
    {
        return $this->hasMany(PinConsole::class);
    }

    /**
     * Is null for a company from before there were types, until staff choose one.
     *
     * @return BelongsTo<CompanyType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CompanyType::class, 'company_type_id');
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'owner_player_uuid', 'uuid');
    }

    /**
     * The `role` on the pivot is a value of CompanyRole. Without a `salary_percentage` the one of the company counts.
     *
     * @return BelongsToMany<Player, $this>
     */
    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'company_employees', 'company_id', 'player_uuid', 'id', 'uuid')
            ->withPivot('role', 'salary_percentage')
            ->withTimestamps();
    }

    /** @return HasMany<Plot, $this> */
    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class, 'owner_company_id');
    }

    /** @return HasMany<CompanyBankAccount, $this> */
    public function bankAccounts(): HasMany
    {
        return $this->hasMany(CompanyBankAccount::class);
    }

    /** @return HasMany<CompanyProduct, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(CompanyProduct::class);
    }

    /** @return HasMany<CompanySale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(CompanySale::class);
    }

    /** @return HasMany<CompanyStockChange, $this> */
    public function stockChanges(): HasMany
    {
        return $this->hasMany(CompanyStockChange::class);
    }

    /**
     * What this company orders at wholesalers.
     *
     * @return HasMany<WholesaleOrder, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(WholesaleOrder::class, 'buyer_company_id');
    }

    /**
     * What other companies order here.
     *
     * @return HasMany<WholesaleOrder, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(WholesaleOrder::class, 'wholesaler_company_id');
    }

    /**
     * Orders from other countries that this wholesaler receives for the buyer.
     *
     * @return HasMany<WholesaleOrder, $this>
     */
    public function receptions(): HasMany
    {
        return $this->hasMany(WholesaleOrder::class, 'receiver_company_id');
    }

    /** @return HasMany<CompanyNotification, $this> */
    public function notifications(): HasMany
    {
        return $this->hasMany(CompanyNotification::class);
    }

    /** @return HasMany<CompanyEarning, $this> */
    public function earnings(): HasMany
    {
        return $this->hasMany(CompanyEarning::class);
    }

    /** @return HasMany<CompanyPayout, $this> */
    public function payouts(): HasMany
    {
        return $this->hasMany(CompanyPayout::class);
    }

    /** @return HasMany<CompanyHistory, $this> */
    public function history(): HasMany
    {
        return $this->hasMany(CompanyHistory::class);
    }
}

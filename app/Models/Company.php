<?php

namespace App\Models;

use App\Enums\CompanyFunction;
use App\Enums\CompanyRole;
use App\Enums\TipScheme;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $salary_percentage
 * @property TipScheme $tip_scheme
 * @property string|null $delivery_fee what a wholesaler asks for receiving an order from another country
 * @property string|null $shop_delivery_fee what a wholesaler asks for bringing an order to a plot of the buyer
 */
#[Fillable(['coc_number', 'name', 'owner_player_uuid', 'holding_company_id', 'company_type_id', 'country_id', 'delivery_fee', 'shop_delivery_fee', 'salary_percentage', 'tip_scheme', 'closed_at'])]
class Company extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'shop_delivery_fee' => 'decimal:2',
            'salary_percentage' => 'decimal:2',
            'tip_scheme' => TipScheme::class,
            'closed_at' => 'datetime',
        ];
    }

    /**
     * Finds the open companies that the player owns or works at, or manages through a holding.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function workedAtBy(Builder $query, Player $player): void
    {
        $query->whereNull('closed_at')->where(fn (Builder $query) => $query
            ->where('owner_player_uuid', $player->uuid)
            ->orWhereHas('employees', fn (Builder $query) => $query->whereKey($player->uuid))
            ->orWhereHas('holding', fn (Builder $query) => self::whereManager($query, $player)));
    }

    /**
     * Finds the open companies that the player owns or manages, also through a holding.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function managedBy(Builder $query, Player $player): void
    {
        $query->whereNull('closed_at')->where(fn (Builder $query) => $query
            ->where('owner_player_uuid', $player->uuid)
            ->orWhere(fn (Builder $query) => self::whereManager($query, $player))
            ->orWhereHas('holding', fn (Builder $query) => self::whereManager($query, $player)));
    }

    /**
     * @param  Builder<Company>  $query
     * @return Builder<Company>
     */
    private static function whereManager(Builder $query, Player $player): Builder
    {
        return $query->whereHas('employees', fn (Builder $query) => $query->whereKey($player->uuid)
            ->where('company_employees.role', CompanyRole::Manager->value));
    }

    /**
     * Finds the open companies that can be in a holding, which are shops and wholesalers.
     *
     * @param  Builder<Company>  $query
     */
    #[Scope]
    protected function canJoinHolding(Builder $query): void
    {
        $query->whereNull('closed_at')->where(fn (Builder $query) => $query->whereNull('company_type_id')
            ->orWhereHas('type', fn (Builder $query) => $query->whereIn('function', [CompanyFunction::Regular, CompanyFunction::Wholesale])));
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

    public function isHolding(): bool
    {
        return $this->type?->function === CompanyFunction::Holding;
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

    /**
     * Finds the plots where a wholesaler can bring an order for this company. They are in the country of the wholesaler.
     * There are none when the wholesaler does not bring orders.
     *
     * @return Collection<int, Plot>
     */
    public function plotsFor(Company $wholesaler): Collection
    {
        if ($wholesaler->shop_delivery_fee === null || $wholesaler->country_id === null) {
            return new Collection;
        }

        return $this->plots()->with('region')->whereRelation('region.city', 'country_id', $wholesaler->country_id)
            ->orderBy('code')->get();
    }

    /** Whether the two companies are in different countries. Returns false when one of them has no country yet. */
    public function isAbroadFrom(Company $other): bool
    {
        return $this->country_id !== null && $other->country_id !== null && $this->country_id !== $other->country_id;
    }

    /**
     * Returns 'owner', 'manager', 'employee', or null for someone who does not work here. The manager of the holding is a
     * manager here too, without being an employee.
     */
    public function roleOf(Player $player): ?string
    {
        return match (true) {
            $this->owner_player_uuid === $player->uuid => 'owner',
            $this->managers()->contains($player) => 'manager',
            default => $this->employees->find($player->uuid)?->getRelationValue('pivot')->role,
        };
    }

    /**
     * Returns the managers, including those of the holding.
     *
     * @return Collection<int, Player>
     */
    public function managers(): Collection
    {
        $isManager = fn (Player $player): bool => $player->getRelationValue('pivot')->role === CompanyRole::Manager->value;

        return $this->employees->filter($isManager)->merge($this->holding?->employees->filter($isManager) ?? []);
    }

    /** The owner of a holding is called the CEO, and its manager the CFO. */
    public function roleName(string $role): string
    {
        return __(($this->isHolding() ? 'dashboard.holding.roles.' : 'dashboard.companies.roles.').$role);
    }

    /**
     * The holding that this company is in.
     *
     * @return BelongsTo<Company, $this>
     */
    public function holding(): BelongsTo
    {
        return $this->belongsTo(self::class, 'holding_company_id');
    }

    /**
     * The companies in this holding. They always have the same owner as the holding.
     *
     * @return HasMany<Company, $this>
     */
    public function subsidiaries(): HasMany
    {
        return $this->hasMany(self::class, 'holding_company_id');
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $last_login
 */
#[Fillable([
    'uuid',
    'username',
    'level',
    'playtime',
    'country_id',
    'language_id',
    'last_region_id',
    'last_login',
    'last_logout',
])]
class Player extends Model
{
    protected $primaryKey = 'uuid';

    public $incrementing = false;

    protected $keyType = 'string';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_login' => 'datetime',
        ];
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'country_id');
    }

    /** @return BelongsTo<Language, $this> */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'language_id');
    }

    /** @return HasMany<PlayerPastUsername, $this> */
    public function pastUsernames(): HasMany
    {
        return $this->hasMany(PlayerPastUsername::class, 'player_uuid');
    }

    /** @return HasMany<CompanyApplication, $this> */
    public function companyApplications(): HasMany
    {
        return $this->hasMany(CompanyApplication::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<PersonalBankAccount, $this> */
    public function personalBankAccounts(): HasMany
    {
        return $this->hasMany(PersonalBankAccount::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<PlayerGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(PlayerGrant::class, 'player_uuid', 'uuid');
    }

    /** @return HasOne<PlayerInventory, $this> */
    public function inventory(): HasOne
    {
        return $this->hasOne(PlayerInventory::class, 'uuid', 'uuid');
    }

    /** @return HasMany<Fridge, $this> */
    public function fridges(): HasMany
    {
        return $this->hasMany(Fridge::class, 'owner_player_uuid', 'uuid');
    }

    /** @return HasMany<Plot, $this> */
    public function ownedPlots(): HasMany
    {
        return $this->hasMany(Plot::class, 'owner_player_uuid', 'uuid');
    }

    /** @return BelongsToMany<Plot, $this> */
    public function memberPlots(): BelongsToMany
    {
        return $this->belongsToMany(Plot::class, 'plot_members', 'player_uuid', 'plot_id', 'uuid', 'id');
    }

    /** @return HasMany<PlayerPrefix, $this> */
    public function prefixes(): HasMany
    {
        return $this->hasMany(PlayerPrefix::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<PlayerChatColor, $this> */
    public function chatColors(): HasMany
    {
        return $this->hasMany(PlayerChatColor::class, 'player_uuid', 'uuid');
    }

    /** @return HasOne<AccountLink, $this> */
    public function accountLink(): HasOne
    {
        return $this->hasOne(AccountLink::class, 'player_uuid', 'uuid');
    }

    /** @return HasOne<PlayerSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(PlayerSetting::class, 'player_uuid', 'uuid')->withDefault();
    }

    /** @return HasOne<PlayerProfessionState, $this> */
    public function professionState(): HasOne
    {
        return $this->hasOne(PlayerProfessionState::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<PlayerProgression, $this> */
    public function progressions(): HasMany
    {
        return $this->hasMany(PlayerProgression::class, 'player_uuid', 'uuid');
    }

    /** @return HasMany<PlayerProgressionUpgrade, $this> */
    public function progressionUpgrades(): HasMany
    {
        return $this->hasMany(PlayerProgressionUpgrade::class, 'player_uuid', 'uuid');
    }
}

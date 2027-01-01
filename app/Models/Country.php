<?php

namespace App\Models;

use Database\Seeders\CountriesSeeder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'iso',
    'flag_code',
    'headdb_id',
])]
class Country extends Model
{
    /** Whether the seeder adds the country. Those cannot be deleted. */
    public function isStandard(): bool
    {
        return in_array($this->iso, array_column(CountriesSeeder::COUNTRIES, 'iso'), true);
    }

    public function isInUse(): bool
    {
        return $this->players()->exists() || $this->cities()->exists() || $this->companies()->exists()
            || $this->onboardingPlayers()->exists();
    }

    /** @return array<string, mixed> */
    public function auditValues(): array
    {
        return $this->only(['name', 'iso', 'flag_code', 'headdb_id']);
    }

    /** @return HasMany<Player, $this> */
    public function players(): HasMany
    {
        return $this->hasMany(Player::class);
    }

    /** @return HasMany<City, $this> */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    /** @return HasMany<Company, $this> */
    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

    /** @return HasMany<OnboardingPlayer, $this> */
    public function onboardingPlayers(): HasMany
    {
        return $this->hasMany(OnboardingPlayer::class);
    }
}

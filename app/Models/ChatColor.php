<?php

namespace App\Models;

use Database\Seeders\ChatColorsSeeder;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'open_tag',
    'close_tag',
    'is_bold',
    'hex',
])]
class ChatColor extends Model
{
    protected function casts(): array
    {
        return ['is_bold' => 'boolean'];
    }

    /** Whether the seeder adds the color. Cities and the onboarding need those, so they cannot be deleted. */
    public function isStandard(): bool
    {
        return in_array($this->name, array_column(ChatColorsSeeder::COLORS, 'name'), true);
    }

    /** Returns how many players have the color for at least one use. */
    public function playerCount(): int
    {
        return $this->playerSelections()->distinct()->count('player_uuid');
    }

    /** @return array<string, mixed> */
    public function auditValues(): array
    {
        return $this->only(['name', 'hex', 'is_bold']);
    }

    /** Returns the name for people, such as `Dark Blue`. Bold is shown separately. */
    public function label(): string
    {
        return Str::headline($this->is_bold ? Str::after($this->name, 'bold_') : $this->name);
    }

    /** @return HasMany<PlayerChatColor, $this> */
    public function playerSelections(): HasMany
    {
        return $this->hasMany(PlayerChatColor::class, 'color_id');
    }
}

<?php

namespace App\Models;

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

    /** Returns the name for people, such as `Dark Blue`. Bold is shown separately. */
    public function label(): string
    {
        return Str::headline(Str::after($this->name, 'bold_'));
    }

    /** @return HasMany<PlayerChatColor, $this> */
    public function playerSelections(): HasMany
    {
        return $this->hasMany(PlayerChatColor::class, 'color_id');
    }
}

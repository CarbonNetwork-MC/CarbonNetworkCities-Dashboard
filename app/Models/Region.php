<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'display_name',
    'city_id',
    'is_discoverable',
    'world',
    'min_x',
    'min_y',
    'min_z',
    'max_x',
    'max_y',
    'max_z',
])]
class Region extends Model
{
    protected function casts(): array
    {
        return [
            'is_discoverable' => 'boolean',
            'min_x' => 'integer',
            'min_y' => 'integer',
            'min_z' => 'integer',
            'max_x' => 'integer',
            'max_y' => 'integer',
            'max_z' => 'integer',
        ];
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return HasMany<Plot, $this> */
    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }
}

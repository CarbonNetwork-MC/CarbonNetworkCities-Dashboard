<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'server_name',
    'world',
    'x',
    'y',
    'z',
    'yaw',
    'pitch',
])]
class TeleportPoint extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'z' => 'float',
            'yaw' => 'float',
            'pitch' => 'float',
        ];
    }

    /** @return HasMany<Teleporter, $this> */
    public function teleporters(): HasMany
    {
        return $this->hasMany(Teleporter::class);
    }
}

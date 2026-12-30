<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'teleport_point_id',
    'world',
    'x',
    'y',
    'z',
])]
class Teleporter extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x' => 'integer',
            'y' => 'integer',
            'z' => 'integer',
        ];
    }

    /** @return BelongsTo<TeleportPoint, $this> */
    public function teleportPoint(): BelongsTo
    {
        return $this->belongsTo(TeleportPoint::class);
    }
}

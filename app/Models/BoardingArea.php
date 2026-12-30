<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'transport_destination_id',
    'world',
    'min_x',
    'min_y',
    'min_z',
    'max_x',
    'max_y',
    'max_z',
])]
class BoardingArea extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_x' => 'integer',
            'min_y' => 'integer',
            'min_z' => 'integer',
            'max_x' => 'integer',
            'max_y' => 'integer',
            'max_z' => 'integer',
        ];
    }

    /** @return BelongsTo<TransportDestination, $this> */
    public function transportDestination(): BelongsTo
    {
        return $this->belongsTo(TransportDestination::class);
    }
}

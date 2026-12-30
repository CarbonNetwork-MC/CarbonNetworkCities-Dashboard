<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'display_name',
    'world',
    'x',
    'y',
    'z',
    'yaw',
    'skin_value',
    'skin_signature',
])]
class TicketNpc extends Model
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
        ];
    }

    /**
     * The destinations that staff chose. Without any, the NPC offers all of them.
     *
     * @return BelongsToMany<TransportDestination, $this>
     */
    public function transportDestinations(): BelongsToMany
    {
        return $this->belongsToMany(TransportDestination::class, 'ticket_npc_destinations')->withTimestamps();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['plot_id', 'world', 'x', 'y', 'z'])]
class PlotLock extends Model
{
    protected function casts(): array
    {
        return [
            'x' => 'integer',
            'y' => 'integer',
            'z' => 'integer',
        ];
    }

    /** @return BelongsTo<Plot, $this> */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    /**
     * Attach a member with the `plot_id` of the lock as extra column.
     *
     * @return BelongsToMany<Player, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'plot_lock_members', 'plot_lock_id', 'player_uuid', 'id', 'uuid')
            ->withPivot('plot_id')
            ->withTimestamps();
    }
}

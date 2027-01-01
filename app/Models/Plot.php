<?php

namespace App\Models;

use App\Enums\PlotType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/** @property PlotType $type */
#[Fillable([
    'code',
    'name',
    'type',
    'region_id',
    'owner_player_uuid',
    'owner_company_id',
    'world',
    'min_x',
    'min_y',
    'min_z',
    'max_x',
    'max_y',
    'max_z',
    'teleport_x',
    'teleport_y',
    'teleport_z',
    'teleport_yaw',
    'teleport_pitch',
])]
class Plot extends Model
{
    protected function casts(): array
    {
        return [
            'type' => PlotType::class,
            'min_x' => 'integer',
            'min_y' => 'integer',
            'min_z' => 'integer',
            'max_x' => 'integer',
            'max_y' => 'integer',
            'max_z' => 'integer',
            'teleport_x' => 'float',
            'teleport_y' => 'float',
            'teleport_z' => 'float',
            'teleport_yaw' => 'float',
            'teleport_pitch' => 'float',
        ];
    }

    /** @return BelongsTo<Region, $this> */
    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    /** @return BelongsTo<Player, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'owner_player_uuid', 'uuid');
    }

    /**
     * A plot belongs to a player or a company, never to both.
     *
     * @return BelongsTo<Company, $this>
     */
    public function ownerCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'owner_company_id');
    }

    /** @return BelongsToMany<Player, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Player::class, 'plot_members', 'plot_id', 'player_uuid', 'id', 'uuid')
            ->withTimestamps();
    }

    /** @return HasMany<Fridge, $this> */
    public function fridges(): HasMany
    {
        return $this->hasMany(Fridge::class, 'owner_plot_id');
    }

    /** @return HasMany<PlacedItem, $this> */
    public function placedItems(): HasMany
    {
        return $this->hasMany(PlacedItem::class);
    }

    /** Whether the plot can be deleted. */
    public function isEmpty(): bool
    {
        return $this->fridges()->doesntExist() && $this->placedItems()->doesntExist();
    }

    /** @return HasMany<PinConsole, $this> */
    public function pinConsoles(): HasMany
    {
        return $this->hasMany(PinConsole::class);
    }

    /**
     * Returns the blocks of everything that belongs to the plot and must stay inside it.
     *
     * @return Collection<int, array{kind: string, world: string, x: int, y: int, z: int}>
     */
    public function blocks(): Collection
    {
        $things = [
            'fridge' => $this->fridges()->get(), 'item' => $this->placedItems()->get(),
            'lock' => $this->locks()->get(), 'console' => $this->pinConsoles()->get(),
        ];

        return collect($things)->flatMap(fn (Collection $rows, string $kind) => $rows->map(fn (Model $row): array => [
            // An item on a slab stands at half a block.
            'kind' => $kind, 'world' => $row->world, 'x' => $row->x, 'y' => (int) floor($row->y), 'z' => $row->z,
        ])->all())->values();
    }

    /** @return HasMany<PlotLock, $this> */
    public function locks(): HasMany
    {
        return $this->hasMany(PlotLock::class);
    }
}

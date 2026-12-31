<?php

namespace App\Support;

use App\Models\Mine;
use App\Models\Plot;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;

/** A box of blocks in one world, the same as BlockBounds in Cities. Both corners belong to it. */
final readonly class BlockBounds
{
    /** @var array{x: int, y: int, z: int} */
    public array $min;

    /** @var array{x: int, y: int, z: int} */
    public array $max;

    /**
     * Takes two opposite corners in any order.
     *
     * @param  array{x: int, y: int, z: int}  $first
     * @param  array{x: int, y: int, z: int}  $second
     */
    public function __construct(public string $world, array $first, array $second)
    {
        $this->min = ['x' => min($first['x'], $second['x']), 'y' => min($first['y'], $second['y']), 'z' => min($first['z'], $second['z'])];
        $this->max = ['x' => max($first['x'], $second['x']), 'y' => max($first['y'], $second['y']), 'z' => max($first['z'], $second['z'])];
    }

    public static function of(Region|Plot|Mine $area): self
    {
        return new self(
            $area->world,
            ['x' => $area->min_x, 'y' => $area->min_y, 'z' => $area->min_z],
            ['x' => $area->max_x, 'y' => $area->max_y, 'z' => $area->max_z],
        );
    }

    /** @return array<string, int|string> the columns of a region, plot or mine */
    public function columns(): array
    {
        return [
            'world' => $this->world,
            'min_x' => $this->min['x'], 'min_y' => $this->min['y'], 'min_z' => $this->min['z'],
            'max_x' => $this->max['x'], 'max_y' => $this->max['y'], 'max_z' => $this->max['z'],
        ];
    }

    public function contains(string $world, int $x, int $y, int $z): bool
    {
        return $this->world === $world
            && $x >= $this->min['x'] && $x <= $this->max['x']
            && $y >= $this->min['y'] && $y <= $this->max['y']
            && $z >= $this->min['z'] && $z <= $this->max['z'];
    }

    public function encloses(self $other): bool
    {
        return $this->contains($other->world, ...$other->min) && $this->contains($other->world, ...$other->max);
    }

    /**
     * Finds the regions, plots or mines that share a block with this box.
     *
     * @template T of Region|Plot|Mine
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public function overlapping(Builder $query): Builder
    {
        $query->where('world', $this->world);
        foreach (['x', 'y', 'z'] as $axis) {
            $query->where("min_{$axis}", '<=', $this->max[$axis])->where("max_{$axis}", '>=', $this->min[$axis]);
        }

        return $query;
    }
}

<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Enums\PlotType;
use App\Models\Plot;
use App\Models\Region;
use App\Models\User;
use App\Support\AreaLock;
use App\Support\BlockBounds;
use Illuminate\Validation\ValidationException;

class UpdatePlot
{
    public function __construct(private readonly ChangePlot $changePlot) {}

    /**
     * Changes the details and borders. The borders decide the region. The code stays, because staff use it in commands.
     *
     * @param  array{x: float, y: float, z: float, yaw: float, pitch: float}|null  $teleport  may be outside the plot, such as on the street
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the plot is not inside one region, overlaps another one or no longer holds its contents
     */
    public function handle(
        User $actor, int $plotId, string $name, PlotType $type, BlockBounds $bounds, ?array $teleport,
    ): bool {
        return AreaLock::run(fn (): bool => $this->changePlot->handle(
            $plotId,
            function (Plot $plot) use ($actor, $name, $type, $bounds, $teleport): bool {
                $plot->fill($bounds->columns());
                if ($plot->isDirty()) {
                    $plot->region_id = $this->check($plot, $bounds)->id;
                }
                $plot->fill(['name' => $name, 'type' => $type]);
                foreach (['x', 'y', 'z', 'yaw', 'pitch'] as $part) {
                    $plot->{"teleport_{$part}"} = $teleport[$part] ?? null;
                }

                return ChangeWorld::save($actor, AuditAction::PlotChanged, $plot) !== null;
            },
        ));
    }

    /** Returns the region of the new borders. */
    private function check(Plot $plot, BlockBounds $bounds): Region
    {
        // The lock also stops others from deleting the region. Regions never overlap, so there is at most one.
        $region = $bounds->overlapping(Region::query())->sharedLock()->get()
            ->first(fn (Region $region): bool => BlockBounds::of($region)->encloses($bounds));
        if ($region === null) {
            throw ValidationException::withMessages(['bounds' => __('dashboard.world.plots.outside_region')]);
        }

        $overlapping = $bounds->overlapping(Plot::query()->whereKeyNot($plot->id))->orderBy('code')->first();
        if ($overlapping !== null) {
            throw ValidationException::withMessages([
                'bounds' => __('dashboard.world.plots.overlaps', ['plot' => $overlapping->code]),
            ]);
        }
        foreach ($plot->blocks() as $block) {
            if (! $bounds->contains($block['world'], $block['x'], $block['y'], $block['z'])) {
                throw ValidationException::withMessages([
                    'bounds' => __('dashboard.world.plots.content_outside', [
                        'thing' => __("dashboard.world.plots.things.{$block['kind']}"),
                        'place' => "{$block['x']}, {$block['y']}, {$block['z']}",
                    ]),
                ]);
            }
        }

        return $region;
    }
}

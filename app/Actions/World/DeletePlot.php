<?php

namespace App\Actions\World;

use App\Enums\AuditAction;
use App\Models\Plot;
use App\Models\User;

class DeletePlot
{
    public function __construct(private readonly ChangePlot $changePlot) {}

    /** Returns false when the plot still has fridges or placed items, because those would lose their owner. */
    public function handle(User $actor, int $plotId): bool
    {
        return $this->changePlot->handle($plotId, function (Plot $plot) use ($actor): bool {
            if (! $plot->isEmpty()) {
                return false;
            }
            ChangeWorld::delete($actor, AuditAction::PlotDeleted, $plot);

            return true;
        });
    }
}

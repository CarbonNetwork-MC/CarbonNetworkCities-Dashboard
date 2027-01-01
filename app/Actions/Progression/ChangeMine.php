<?php

namespace App\Actions\Progression;

use App\Enums\AuditAction;
use App\Models\Mine;
use App\Models\MineOre;
use App\Models\User;
use App\Support\BlockBounds;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

/** Changes or deletes a mine. Staff create a mine in the game, where they can see the borders. */
class ChangeMine
{
    public function __construct(private readonly ChangeProgression $changeProgression) {}

    /**
     * Changes which blocks come back in the mine.
     *
     * @param  array<string, string>  $shares  the percentage of every block
     * @return bool false when nothing changed
     *
     * @throws ValidationException when a block is not an ore
     */
    public function setBlocks(User $actor, int $mineId, array $shares): bool
    {
        return $this->changeProgression->handle(ChangeProgression::MINES, function () use ($actor, $mineId, $shares): ?Mine {
            // The locks stop others from removing one of these ores until the mine is saved.
            $ores = MineOre::query()->whereIn('block_material', array_keys($shares))->orderBy('id')->lockForUpdate()->count();
            if ($ores !== count($shares)) {
                throw ValidationException::withMessages(['blocks' => __('dashboard.progression.mines.unknown_ore')]);
            }
            $mine = Mine::query()->lockForUpdate()->findOrFail($mineId);

            return StaffAudit::save($actor, AuditAction::MineBlocksSet, $mine->fill(['blocks' => Mine::pattern($shares)]));
        });
    }

    /**
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the mine overlaps another one
     */
    public function setBorders(User $actor, int $mineId, BlockBounds $bounds): bool
    {
        return $this->changeProgression->handle(ChangeProgression::MINES, function () use ($actor, $mineId, $bounds): ?Mine {
            // All mines are locked, so two mines cannot move to the same place at once.
            $mine = Mine::query()->orderBy('id')->lockForUpdate()->get()->findOrFail($mineId);
            $other = $bounds->overlapping(Mine::query()->whereKeyNot($mineId))->orderBy('name')->first();
            if ($other !== null) {
                throw ValidationException::withMessages([
                    'bounds' => __('dashboard.progression.mines.overlaps', ['mine' => $other->name]),
                ]);
            }

            return StaffAudit::save($actor, AuditAction::MineBordersSet, $mine->fill($bounds->columns()));
        });
    }

    public function delete(User $actor, int $mineId): void
    {
        $this->changeProgression->handle(ChangeProgression::MINES, fn (): Mine => StaffAudit::delete(
            $actor, AuditAction::MineDeleted, Mine::query()->lockForUpdate()->findOrFail($mineId),
        ));
    }
}

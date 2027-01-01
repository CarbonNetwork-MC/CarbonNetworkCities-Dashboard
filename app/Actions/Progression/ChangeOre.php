<?php

namespace App\Actions\Progression;

use App\Enums\AuditAction;
use App\Models\Item;
use App\Models\Mine;
use App\Models\MineOre;
use App\Models\ProgressionSetting;
use App\Models\User;
use App\Support\StaffAudit;
use Illuminate\Validation\ValidationException;

/** Adds, changes or removes a block that players can mine. */
class ChangeOre
{
    /** The same maximum as `/mine setore` in Cities. */
    public const MAX_EXPERIENCE = 10000;

    public function __construct(private readonly ChangeProgression $changeProgression) {}

    /**
     * @param  int|null  $oreId  null for a new ore
     * @param  string  $block  only used for a new ore
     * @return bool false when nothing changed
     *
     * @throws ValidationException when the block already is an ore, or players cannot get the item
     */
    public function save(User $actor, ?int $oreId, string $block, int $itemId, int $experience, int $level): bool
    {
        return $this->changeProgression->handle(
            ChangeProgression::MINES,
            function () use ($actor, $oreId, $block, $itemId, $experience, $level): ?MineOre {
                $this->check($oreId === null ? $block : null, $itemId);
                $ore = $oreId === null
                    ? new MineOre(['block_material' => $block])
                    : MineOre::query()->lockForUpdate()->findOrFail($oreId);
                $ore->fill(['item_id' => $itemId, 'experience' => $experience, 'required_level' => $level]);
                if ($ore->exists) {
                    return StaffAudit::save($actor, AuditAction::MineOreChanged, $ore);
                }
                $ore->save();
                StaffAudit::record($actor, AuditAction::MineOreAdded, $ore, after: StaffAudit::values($ore));

                return $ore;
            },
        );
    }

    /** @throws ValidationException when a mine still uses the block */
    public function delete(User $actor, int $oreId): void
    {
        $this->changeProgression->handle(ChangeProgression::MINES, function () use ($actor, $oreId): MineOre {
            $ore = MineOre::query()->lockForUpdate()->findOrFail($oreId);
            $mine = Mine::query()->orderBy('name')->get()
                ->first(fn (Mine $mine): bool => isset($mine->shares()[$ore->block_material]));
            if ($mine !== null) {
                throw ValidationException::withMessages([
                    'ore' => __('dashboard.progression.ores.in_use', ['mine' => $mine->name]),
                ]);
            }

            return StaffAudit::delete($actor, AuditAction::MineOreRemoved, $ore);
        });
    }

    private function check(?string $newBlock, int $itemId): void
    {
        if ($newBlock !== null && MineOre::query()->where('block_material', $newBlock)->exists()) {
            throw ValidationException::withMessages(['block' => __('dashboard.progression.ores.exists')]);
        }
        if ($newBlock !== null && ProgressionSetting::query()->where('depleted_block', $newBlock)->exists()) {
            throw ValidationException::withMessages(['block' => __('dashboard.progression.ores.is_depleted_block')]);
        }
        if (Item::query()->sharedLock()->find($itemId)?->isGrantable() !== true) {
            throw ValidationException::withMessages(['item' => __('dashboard.progression.item_unavailable')]);
        }
    }
}

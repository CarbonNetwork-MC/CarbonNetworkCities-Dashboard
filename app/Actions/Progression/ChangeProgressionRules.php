<?php

namespace App\Actions\Progression;

use App\Enums\AuditAction;
use App\Enums\Profession;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\MineOre;
use App\Models\ProgressionSetting;
use App\Models\ProgressionUpgradeSetting;
use App\Models\User;
use App\Support\StaffAudit;
use Closure;
use Illuminate\Validation\ValidationException;

/** Changes the rules of professions and mines. Every change works for all players at once. */
class ChangeProgressionRules
{
    public function __construct(private readonly ChangeProgression $changeProgression) {}

    /**
     * @param  array<string, mixed>  $values  the columns of the settings
     * @return bool false when nothing changed
     *
     * @throws ValidationException when something still needs a higher level, or players can mine the empty block
     */
    public function setRules(User $actor, array $values): bool
    {
        return $this->change(function (ProgressionSetting $settings) use ($actor, $values): bool {
            $settings->fill($values);
            $highest = max(
                (int) MineOre::query()->max('required_level'),
                (int) ProgressionUpgradeSetting::query()->max('required_level'),
                (int) LevelPrefix::query()->max('level'),
            );
            if ($settings->maximum_level < $highest) {
                throw ValidationException::withMessages([
                    'values.maximum_level' => __('dashboard.progression.rules.level_in_use', ['level' => $highest]),
                ]);
            }
            if (MineOre::query()->where('block_material', $settings->depleted_block)->exists()) {
                throw ValidationException::withMessages([
                    'values.depleted_block' => __('dashboard.progression.rules.block_is_ore'),
                ]);
            }

            return StaffAudit::save($actor, AuditAction::ProgressionRulesChanged, $settings) !== null;
        });
    }

    /**
     * @param  array<string, array{required_level: int, costs: list<int>, effect_per_rank: float}>  $upgrades
     * @return bool false when nothing changed
     */
    public function setUpgrades(User $actor, array $upgrades): bool
    {
        return $this->change(function (ProgressionSetting $settings) use ($actor, $upgrades): bool {
            $changed = false;
            foreach ($upgrades as $key => $values) {
                $this->checkLevel($settings, $values['required_level'], "upgrades.{$key}.required_level");
                $upgrade = ProgressionUpgradeSetting::query()->where('upgrade', $key)->firstOrFail()->fill($values);
                $changed = StaffAudit::save($actor, AuditAction::ProgressionUpgradeChanged, $upgrade) !== null || $changed;
            }

            return $changed;
        });
    }

    /**
     * Replaces the prefixes of a profession. Players keep the ones that they already have.
     *
     * @param  array<string, int>  $prefixes  the level of every prefix
     * @return bool false when nothing changed
     */
    public function setPrefixes(User $actor, Profession $profession, array $prefixes): bool
    {
        return $this->change(function (ProgressionSetting $settings) use ($actor, $profession, $prefixes): bool {
            foreach (array_values($prefixes) as $index => $level) {
                $this->checkLevel($settings, $level, "prefixes.{$index}.level");
            }
            $rows = LevelPrefix::query()->where('profession', $profession);
            $before = $rows->clone()->orderBy('level')->orderBy('id')->pluck('level', 'prefix')->all();
            asort($prefixes);
            if ($before === $prefixes) {
                return false;
            }

            $rows->clone()->whereNotIn('prefix', array_keys(array_intersect_key($prefixes, $before)))->delete();
            foreach ($prefixes as $prefix => $level) {
                LevelPrefix::query()->updateOrCreate(['profession' => $profession, 'prefix' => $prefix], ['level' => $level]);
            }
            StaffAudit::record($actor, AuditAction::ProgressionPrefixesChanged, $settings, $before, $prefixes);

            return true;
        });
    }

    /**
     * Replaces the items that Gem Finder gives.
     *
     * @param  list<int>  $itemIds
     * @return bool false when nothing changed
     *
     * @throws ValidationException when players cannot get one of the items
     */
    public function setGems(User $actor, array $itemIds): bool
    {
        return $this->change(function (ProgressionSetting $settings) use ($actor, $itemIds): bool {
            $current = GemItem::query()->pluck('item_id')->all();
            $added = array_values(array_diff($itemIds, $current));
            $removed = array_values(array_diff($current, $itemIds));
            if ($added === [] && $removed === []) {
                return false;
            }
            $items = Item::query()->whereKey($added)->orderBy('id')->lockForUpdate()->get();
            if ($items->count() !== count($added) || ! $items->every->canReplaceFood()) {
                throw ValidationException::withMessages(['gems' => __('dashboard.progression.item_unavailable')]);
            }

            $before = $this->gemNames();
            GemItem::query()->whereIn('item_id', $removed)->delete();
            foreach ($added as $itemId) {
                GemItem::query()->create(['item_id' => $itemId]);
            }
            StaffAudit::record(
                $actor, AuditAction::ProgressionGemsChanged, $settings, ['gems' => $before], ['gems' => $this->gemNames()],
            );

            return true;
        });
    }

    /** @return list<string> */
    private function gemNames(): array
    {
        return array_values(Item::query()->whereIn('id', GemItem::query()->select('item_id'))->orderBy('id')->pluck('internal_id')->all());
    }

    private function checkLevel(ProgressionSetting $settings, int $level, string $field): void
    {
        if ($level > $settings->maximum_level) {
            throw ValidationException::withMessages([
                $field => __('dashboard.progression.rules.level_too_high', ['level' => $settings->maximum_level]),
            ]);
        }
    }

    /**
     * Locks the settings, so changes of the rules run one after the other.
     *
     * @param  Closure(ProgressionSetting): bool  $change  returns whether something changed
     */
    private function change(Closure $change): bool
    {
        return $this->changeProgression->handle(ChangeProgression::RULES, function () use ($change): ?ProgressionSetting {
            $settings = ProgressionSetting::query()->lockForUpdate()->findOrFail(ProgressionSetting::ID);

            return $change($settings) ? $settings : null;
        });
    }
}

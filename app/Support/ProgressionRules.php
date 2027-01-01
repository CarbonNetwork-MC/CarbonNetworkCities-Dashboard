<?php

namespace App\Support;

use App\Enums\ProgressionUpgrade;
use App\Models\ProgressionSetting;
use App\Models\ProgressionUpgradeSetting;
use Illuminate\Database\Eloquent\Collection;

/** Calculates levels and points in the same way as LevelCurve and SkillTree in Cities. */
final readonly class ProgressionRules
{
    /** @param  Collection<int, ProgressionUpgradeSetting>  $upgrades */
    private function __construct(public ProgressionSetting $settings, public Collection $upgrades) {}

    /** Returns null when ProgressionSettingsSeeder did not run yet. */
    public static function current(): ?self
    {
        $settings = ProgressionSetting::query()->find(ProgressionSetting::ID);

        return $settings === null ? null : new self($settings, ProgressionUpgradeSetting::query()
            ->whereIn('upgrade', array_column(ProgressionUpgrade::cases(), 'value'))->orderBy('id')->get());
    }

    /** The experience between a level and the next one. */
    public function costOf(int $level): int
    {
        return $this->settings->experience_factor * $level ** 2;
    }

    /** The total experience at which a level starts. */
    public function experienceFor(int $level): int
    {
        return $this->settings->experience_factor * intdiv(($level - 1) * $level * (2 * $level - 1), 6);
    }

    public function levelAt(float $experience): int
    {
        $level = 1;
        while ($level < $this->settings->maximum_level && $experience >= $this->experienceFor($level + 1)) {
            $level++;
        }

        return $level;
    }

    /** All points a player received up to this level. */
    public function pointsAt(int $level): int
    {
        $doubled = max(0, $level - max(1, $this->settings->double_points_from_level - 1));

        return $this->settings->points_per_level * (max(0, $level - 1) + $doubled);
    }

    /** @param  array<string, int>  $ranks  the rank of every bought upgrade */
    public function spentPoints(array $ranks): int
    {
        return (int) $this->upgrades->sum(
            fn (ProgressionUpgradeSetting $upgrade): int => $upgrade->spentPoints($ranks[$upgrade->upgrade->value] ?? 0),
        );
    }
}

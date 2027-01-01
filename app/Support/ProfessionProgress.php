<?php

namespace App\Support;

use App\Enums\ItemKind;
use App\Enums\Profession;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\MineOre;
use App\Models\Player;
use App\Models\ProgressionUpgradeSetting;

/** What a player reached in one profession, as `/profession` and `/skills` in Cities show it. */
final readonly class ProfessionProgress
{
    /**
     * @param  float  $gained  the experience since the level started. At the highest level it keeps counting from the level before
     * @param  int  $cost  the experience between the level and the next one
     * @param  list<array{name: string, description: string, rank: int, maximum: int, effect: float}>  $upgrades
     * @param  array{level: int, rewards: list<string>}|null  $next  the next level with something new
     */
    private function __construct(
        public Profession $profession,
        public bool $active,
        public int $level,
        public bool $maximum,
        public float $total,
        public float $gained,
        public int $cost,
        public int $points,
        public array $upgrades,
        public ?array $next,
    ) {}

    /** @return list<self> the active profession first, then the others in which the player has experience */
    public static function of(Player $player): array
    {
        $rules = ProgressionRules::current();
        if ($rules === null) {
            return [];
        }

        $active = $player->professionState?->active_profession;
        $experience = $player->progressions->pluck('experience', 'profession.value');
        $ranks = $player->progressionUpgrades->groupBy('profession.value')->map->pluck('rank', 'upgrade');

        return array_values(collect(Profession::cases())
            ->filter(fn (Profession $profession): bool => $profession === $active || (float) $experience->get($profession->value) > 0)
            ->sortByDesc(fn (Profession $profession): bool => $profession === $active)
            ->map(fn (Profession $profession): self => self::calculate(
                $rules, $profession, $profession === $active,
                (float) $experience->get($profession->value), $ranks->get($profession->value)?->all() ?? [],
            ))
            ->all());
    }

    /** From 0 to 100, with one decimal. It is rounded down, so 100 is only shown for a full level. */
    public function percentage(): float
    {
        return min(100.0, floor($this->gained / $this->cost * 1000) / 10);
    }

    /** @param  array<string, int>  $ranks */
    private static function calculate(
        ProgressionRules $rules, Profession $profession, bool $active, float $total, array $ranks,
    ): self {
        $level = $rules->levelAt($total);
        $maximum = $level === $rules->settings->maximum_level;
        $shown = $maximum ? max(1, $level - 1) : $level;
        $upgrades = $rules->upgrades->filter(
            fn (ProgressionUpgradeSetting $upgrade): bool => $upgrade->upgrade->profession() === $profession,
        );

        return new self(
            $profession, $active, $level, $maximum, $total,
            $total - $rules->experienceFor($shown), $rules->costOf($shown),
            $upgrades->isEmpty() ? 0 : max(0, $rules->pointsAt($level) - $rules->spentPoints($ranks)),
            array_values($upgrades->map(function (ProgressionUpgradeSetting $upgrade) use ($ranks): array {
                $maximum = count($upgrade->costs);
                $rank = min($maximum, $ranks[$upgrade->upgrade->value] ?? 0);

                return [
                    'name' => $upgrade->upgrade->label(),
                    'description' => __("dashboard.progression.upgrades.{$upgrade->upgrade->value}.description"),
                    'rank' => $rank, 'maximum' => $maximum, 'effect' => $rank * $upgrade->effect_per_rank,
                ];
            })->all()),
            $maximum ? null : self::next($rules, $profession, $level),
        );
    }

    /** @return array{level: int, rewards: list<string>}|null */
    private static function next(ProgressionRules $rules, Profession $profession, int $level): ?array
    {
        $rewards = [];
        foreach (Item::query()->where('enabled', true)->orderBy('id')->get() as $item) {
            $tool = $item->kind() === ItemKind::Tool ? $item->data['tool'] ?? [] : [];
            if (($tool['profession'] ?? null) === $profession->value && ($tool['level_reward'] ?? false)) {
                $rewards[(int) ($tool['required_level'] ?? 1)][] = $item->plainName();
            }
        }
        foreach (LevelPrefix::query()->where('profession', $profession)->orderBy('id')->get() as $prefix) {
            $rewards[$prefix->level][] = __('dashboard.progression.reward_prefix', ['prefix' => $prefix->prefix]);
        }
        foreach ($rules->upgrades as $upgrade) {
            if ($upgrade->upgrade->profession() === $profession) {
                $rewards[$upgrade->required_level][] = __('dashboard.progression.reward_upgrade', [
                    'upgrade' => $upgrade->upgrade->label(),
                ]);
            }
        }
        if ($profession === Profession::Mining) {
            foreach (MineOre::query()->orderBy('id')->get() as $ore) {
                $rewards[$ore->required_level][] = __('dashboard.progression.reward_ore', [
                    'block' => Materials::label($ore->block_material),
                ]);
            }
        }

        $levels = array_filter(
            array_keys($rewards), fn (int $reward): bool => $reward > $level && $reward <= $rules->settings->maximum_level,
        );

        return $levels === [] ? null : ['level' => min($levels), 'rewards' => $rewards[min($levels)]];
    }
}

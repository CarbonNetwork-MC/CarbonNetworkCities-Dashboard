<?php

use App\Actions\Players\AddPlayerPrefix;
use App\Actions\Progression\ChangeProgressionRules;
use App\Enums\DashboardPermission;
use App\Enums\Profession;
use App\Enums\ProgressionUpgrade;
use App\Models\GemItem;
use App\Models\Item;
use App\Models\LevelPrefix;
use App\Models\ProgressionUpgradeSetting;
use App\Support\Decimals;
use App\Support\Materials;
use App\Support\ProgressionRules;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** The rules of professions and mines. */
new class extends Component
{
    /** Only Mining has upgrades and prefixes so far. */
    private const PROFESSION = Profession::Mining;

    /** The lowest and highest value of every number, by its part of the form. ProgressionSettingsRepository in Cities refuses anything else. */
    private const NUMBERS = [
        'levels' => ['maximum_level' => [2, 1000], 'experience_factor' => [1, 1000000]],
        'bonus' => ['daily_bonus_minutes' => [1, 1440], 'daily_bonus_multiplier' => [1, 100]],
        'points' => ['points_per_level' => [1, 100], 'double_points_from_level' => [2, 1000]],
        'costs' => [
            'switch_price_base' => [0, 1000000000], 'switch_price_per_level' => [0, 1000000],
            'reset_price_per_point' => [0, 1000000],
        ],
        'mines' => ['ore_respawn_seconds' => [1, 86400], 'mine_reset_minutes' => [1, 1440]],
    ];

    private const DECIMALS = ['daily_bonus_multiplier'];

    private const MAX_RANKS = 20;

    /** @var array<string, string> */
    public array $values = [];

    /** @var list<string> */
    public array $professions = [];

    /** @var array<string, array{required_level: string, costs: string, effect_per_rank: string}> */
    public array $upgrades = [];

    /** @var list<array{level: string, prefix: string}> */
    public array $prefixes = [];

    /** @var list<string> */
    public array $gems = [];

    public function mount(): void
    {
        $rules = ProgressionRules::current();
        if ($rules === null) {
            return;
        }

        foreach ([...array_merge(...array_values(array_map(array_keys(...), self::NUMBERS))), 'depleted_block'] as $field) {
            $this->values[$field] = (string) $rules->settings->{$field};
        }
        $this->professions = array_values($rules->settings->available_professions->pluck('value')->all());
        foreach ($rules->upgrades as $upgrade) {
            $this->upgrades[$upgrade->upgrade->value] = [
                'required_level' => (string) $upgrade->required_level,
                'costs' => implode(', ', $upgrade->costs),
                'effect_per_rank' => (string) $upgrade->effect_per_rank,
            ];
        }
        $this->loadPrefixes();
        $this->gems = array_values(GemItem::query()->orderBy('id')->pluck('item_id')->map(strval(...))->all());
    }

    public function addPrefix(): void
    {
        $this->prefixes[] = ['level' => '', 'prefix' => ''];
    }

    public function removePrefix(int $index): void
    {
        unset($this->prefixes[$index]);
        $this->prefixes = array_values($this->prefixes);
        $this->resetErrorBag();
    }

    public function saveRules(ChangeProgressionRules $changeRules): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $rules = ['values.depleted_block' => ['required', 'string', 'in:'.implode(',', Materials::blocks())]];
        $names = ['professions' => __('dashboard.progression.rules.available_professions')];
        $values = [];
        foreach (array_merge(...array_values(self::NUMBERS)) as $field => [$minimum, $maximum]) {
            $this->values[$field] = Decimals::normalize((string) ($this->values[$field] ?? ''));
            $isDecimal = in_array($field, self::DECIMALS, true);
            $rules["values.{$field}"] = ['required', ...$isDecimal ? ['numeric', 'decimal:0,2'] : ['integer'], "between:{$minimum},{$maximum}"];
            $names["values.{$field}"] = __("dashboard.progression.rules.fields.{$field}");
            $values[$field] = $isDecimal ? (float) $this->values[$field] : (int) $this->values[$field];
        }
        $this->values['depleted_block'] = Materials::normalize((string) ($this->values['depleted_block'] ?? ''));
        $rules['professions'] = ['required', 'array'];
        $rules['professions.*'] = [Rule::enum(Profession::class)];
        $this->validate($rules, [
            'values.depleted_block.in' => __('dashboard.progression.unknown_block'),
        ], [...$names, 'values.depleted_block' => __('dashboard.progression.rules.fields.depleted_block')]);

        $this->notify($changeRules->setRules(auth()->user(), [
            ...$values,
            'depleted_block' => $this->values['depleted_block'],
            // Always in the same order, so another order is not a change.
            'available_professions' => array_values(array_filter(
                Profession::cases(), fn (Profession $profession): bool => in_array($profession->value, $this->professions, true),
            )),
        ]));
    }

    public function saveUpgrades(ChangeProgressionRules $changeRules): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $names = $values = [];
        // The browser can only change the upgrades that exist.
        foreach (ProgressionUpgradeSetting::query()->pluck('upgrade') as $upgrade) {
            $key = $upgrade->value;
            $this->upgrades[$key]['effect_per_rank'] = Decimals::normalize((string) ($this->upgrades[$key]['effect_per_rank'] ?? ''));
            foreach (['required_level', 'costs', 'effect_per_rank'] as $field) {
                $names["upgrades.{$key}.{$field}"] = __("dashboard.progression.rules.upgrade_fields.{$field}");
            }
            $values[$key] = [
                'required_level' => (int) ($this->upgrades[$key]['required_level'] ?? 0),
                'costs' => array_map(intval(...), preg_split('/[\s,]+/', (string) ($this->upgrades[$key]['costs'] ?? ''), flags: PREG_SPLIT_NO_EMPTY) ?: []),
                'effect_per_rank' => (float) $this->upgrades[$key]['effect_per_rank'],
            ];
        }
        $this->validate([
            'upgrades.*.required_level' => ['required', 'integer', 'min:1'],
            'upgrades.*.costs' => ['required', 'string', 'regex:/^\s*[1-9]\d{0,2}(\s*[,\s]\s*[1-9]\d{0,2}){0,'.(self::MAX_RANKS - 1).'}\s*$/D'],
            'upgrades.*.effect_per_rank' => ['required', 'numeric', 'decimal:0,2', 'between:0.01,100'],
        ], ['upgrades.*.costs.regex' => __('dashboard.progression.rules.costs_format', ['count' => self::MAX_RANKS])], $names);

        $this->notify($changeRules->setUpgrades(auth()->user(), $values));
    }

    public function savePrefixes(ChangeProgressionRules $changeRules): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        foreach ($this->prefixes as $index => $row) {
            $this->prefixes[$index]['prefix'] = trim((string) ($row['prefix'] ?? ''));
        }
        $this->validate([
            'prefixes' => ['array', 'max:100'],
            'prefixes.*.level' => ['required', 'integer', 'min:1'],
            'prefixes.*.prefix' => [
                'required', 'string', 'distinct:ignore_case', 'max:'.AddPlayerPrefix::MAX_LENGTH, 'regex:'.AddPlayerPrefix::PATTERN,
            ],
        ], ['prefixes.*.prefix.regex' => __('dashboard.players.prefix_format')], [
            'prefixes.*.level' => __('dashboard.players.level'), 'prefixes.*.prefix' => __('dashboard.player.prefix'),
        ]);

        $this->notify($changeRules->setPrefixes(
            auth()->user(), self::PROFESSION, array_map(intval(...), array_column($this->prefixes, 'level', 'prefix')),
        ));
        $this->loadPrefixes();
    }

    public function saveGems(ChangeProgressionRules $changeRules): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->validate(['gems' => ['array', 'max:100'], 'gems.*' => ['integer', 'distinct']], attributes: [
            'gems' => __('dashboard.progression.rules.gems'),
        ]);

        $this->notify($changeRules->setGems(auth()->user(), array_values(array_map(intval(...), $this->gems))));
    }

    public function render()
    {
        $current = GemItem::query()->pluck('item_id')->all();

        return $this->view([
            'ready' => $this->values !== [],
            'numbers' => self::NUMBERS,
            'decimals' => self::DECIMALS,
            'allProfessions' => Profession::cases(),
            'upgradeLabels' => collect(ProgressionUpgrade::cases())
                ->mapWithKeys(fn (ProgressionUpgrade $upgrade): array => [$upgrade->value => $upgrade->label()]),
            'items' => Item::query()->get()
                ->filter(fn (Item $item): bool => $item->canReplaceFood() || in_array($item->id, $current, true))
                ->sortBy(fn (Item $item) => $item->plainName()),
        ])->title(__('dashboard.progression.rules.title'));
    }

    private function loadPrefixes(): void
    {
        $this->prefixes = array_values(LevelPrefix::query()->where('profession', self::PROFESSION)
            ->orderBy('level')->orderBy('id')->get()
            ->map(fn (LevelPrefix $prefix): array => ['level' => (string) $prefix->level, 'prefix' => $prefix->prefix])->all());
    }

    private function notify(bool $changed): void
    {
        if ($changed) {
            Toaster::success(__('dashboard.progression.rules.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
    }
};

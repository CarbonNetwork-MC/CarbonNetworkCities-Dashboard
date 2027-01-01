<?php

use App\Actions\Items\ChangeItems;
use App\Actions\Items\SaveItem;
use App\Actions\Items\SetItemEnabled;
use App\Enums\DashboardPermission;
use App\Enums\ItemKind;
use App\Enums\Profession;
use App\Models\Country;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Support\ItemUsage;
use App\Support\Materials;
use App\Support\MiniMessage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates an item, or changes one. */
new class extends Component
{
    private const UNITS = ['days' => 86400, 'hours' => 3600, 'minutes' => 60, 'seconds' => 1];

    /** Cities only has tools for mining so far. */
    private const PROFESSIONS = [Profession::Mining];

    private const MAX_LORE_LINES = 10;

    /** Is null for a new item. */
    #[Locked]
    public ?int $itemId = null;

    public string $key = '';

    public string $kind = 'regular';

    public string $category = '';

    public string $name = '';

    public string $material = '';

    public string $lore = '';

    public string $model = '';

    /** Is `street`, `plot` or empty when players cannot place it. */
    public string $area = '';

    public string $width = '1';

    public string $height = '1';

    public string $shelfLife = '1';

    public string $unit = 'days';

    /** How fast food spoils, as a percentage of the normal speed. */
    public string $normal = '100';

    public string $fridge = '25';

    public string $freezer = '5';

    public string $spoiled = '';

    public string $profession = 'mining';

    public string $level = '1';

    public string $speed = '4';

    public bool $reward = false;

    /** @var list<int|string> the countries that the item comes from; empty for everywhere */
    public array $countries = [];

    public function mount(?int $item = null): void
    {
        $this->itemId = $item;
        $current = $this->item();
        if ($current === null) {
            return;
        }

        $data = $current->data ?? [];
        $this->key = $current->internal_id;
        $this->kind = $current->kind()->value;
        $this->category = (string) $current->category_id;
        $this->name = $current->display_name;
        $this->material = $current->material;
        $this->lore = implode("\n", $data['lore'] ?? []);
        $this->model = $data['item_model'] ?? '';
        $this->countries = $current->countries->modelKeys();
        if (isset($data['placement'])) {
            $this->area = $data['placement']['area'];
            $this->width = (string) $data['placement']['width'];
            $this->height = (string) $data['placement']['height'];
        }
        if (isset($data['food'])) {
            $seconds = (int) $data['food']['shelf_life_seconds'];
            $this->unit = (string) array_find_key(self::UNITS, fn (int $size): bool => $seconds % $size === 0);
            $this->shelfLife = (string) intdiv($seconds, self::UNITS[$this->unit]);
            $this->normal = $this->percentage($data['food']['normal_decay_rate']);
            $this->fridge = $this->percentage($data['food']['refrigerated_decay_rate']);
            $this->freezer = $this->percentage($data['food']['frozen_decay_rate']);
            $this->spoiled = (string) $current->spoiledItemId();
        }
        if (isset($data['tool'])) {
            $this->profession = $data['tool']['profession'];
            $this->level = (string) $data['tool']['required_level'];
            $this->speed = (string) $data['tool']['speed'];
            $this->reward = (bool) ($data['tool']['level_reward'] ?? false);
        }
    }

    public function save(SaveItem $saveItem): void
    {
        $this->authorize(DashboardPermission::ManageItems->value);
        $current = $this->item();
        $kind = $current?->kind() ?? ItemKind::tryFrom($this->kind) ?? ItemKind::Regular;
        $this->normalize();
        $this->check($kind, $current === null);

        $values = [
            'category_id' => (int) $this->category,
            'display_name' => $this->name,
            'material' => $this->material,
            'lore' => $this->loreLines(),
            'item_model' => $this->model === '' ? null : $this->model,
            'placement' => ! $kind->isPlaceable() || $this->area === '' ? null : [
                'area' => $this->area, 'width' => (int) $this->width, 'height' => (float) $this->height,
            ],
            'food' => $kind !== ItemKind::Food ? null : [
                'shelf_life_seconds' => (int) $this->shelfLife * self::UNITS[$this->unit],
                'normal_decay_rate' => (float) $this->normal / 100,
                'refrigerated_decay_rate' => (float) $this->fridge / 100,
                'frozen_decay_rate' => (float) $this->freezer / 100,
                'spoiled_item_definition_id' => $this->spoiled === '' ? null : (int) $this->spoiled,
            ],
            'tool' => $kind !== ItemKind::Tool ? null : [
                'profession' => $this->profession,
                'required_level' => (int) $this->level,
                'speed' => (float) $this->speed,
                'level_reward' => $this->reward,
            ],
            'country_ids' => $this->hasOrigin($kind) ? array_map(intval(...), $this->countries) : [],
        ];

        if ($current === null) {
            $item = $saveItem->create(auth()->user(), $this->key, $kind, $values);
            Toaster::success(__('dashboard.items.created'));
            $this->redirectRoute('admin.items.edit', $item->id);

            return;
        }
        if ($saveItem->update(auth()->user(), $current->id, $values)) {
            Toaster::success(__('dashboard.items.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
    }

    public function setEnabled(bool $enabled, SetItemEnabled $setItemEnabled): void
    {
        $this->authorize(DashboardPermission::ManageItems->value);
        abort_if($this->itemId === null, 404);
        $this->resetErrorBag();
        if ($setItemEnabled->handle(auth()->user(), $this->itemId, $enabled)) {
            Toaster::success(__($enabled ? 'dashboard.items.turned_on' : 'dashboard.items.turned_off'));
        }
    }

    public function render()
    {
        $item = $this->item();
        $kind = $item?->kind() ?? ItemKind::tryFrom($this->kind) ?? ItemKind::Regular;
        $title = $item?->plainName() ?? __('dashboard.items.create');

        return $this->view([
            'item' => $item,
            'itemKind' => $kind,
            'title' => $title,
            'kinds' => ItemKind::creatable(),
            'categories' => ItemCategory::query()->orderBy('display_name')->get(),
            'allCountries' => $this->hasOrigin($kind) ? Country::query()->orderBy('name')->get() : [],
            'units' => array_keys(self::UNITS),
            'professions' => self::PROFESSIONS,
            'textIsValid' => array_all([$this->name, ...$this->loreLines()], MiniMessage::isValid(...)),
            'loreLines' => $this->loreLines(),
            'spoiledItems' => $kind !== ItemKind::Food ? [] : Item::query()->where('enabled', true)->get()
                ->filter->canReplaceFood()->sortBy(fn (Item $item): string => $item->plainName()),
            'usage' => $item === null ? [] : ItemUsage::counts($item),
            'neededFor' => $item === null ? null : ItemUsage::neededFor($item),
        ])->title($title);
    }

    private function normalize(): void
    {
        $this->key = trim($this->key);
        $this->name = trim($this->name);
        $this->model = trim($this->model);
        $this->material = Materials::normalize($this->material);
        foreach (['height', 'normal', 'fridge', 'freezer', 'speed'] as $field) {
            $this->{$field} = str_replace(',', '.', trim($this->{$field}));
        }
    }

    private function check(ItemKind $kind, bool $isNew): void
    {
        $text = function (string $attribute, mixed $value, Closure $fail): void {
            if (! MiniMessage::isValid((string) $value)) {
                $fail(__('dashboard.items.text_format'));
            }
        };
        $rules = [
            'category' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100', $text, function (string $attribute, mixed $value, Closure $fail): void {
                if (trim(strip_tags((string) $value)) === '') {
                    $fail(__('validation.required', ['attribute' => __('dashboard.items.name')]));
                }
            }],
            'material' => ['required', 'string', 'in:'.implode(',', Materials::all())],
            'model' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9_.-]+:[a-z0-9_.\/-]+$/D'],
            'lore' => ['nullable', 'string', 'max:2000', function (string $attribute, mixed $value, Closure $fail): void {
                $lines = $this->loreLines();
                if (count($lines) > self::MAX_LORE_LINES) {
                    $fail(__('dashboard.items.lore_too_long', ['count' => self::MAX_LORE_LINES]));
                } elseif (! array_all($lines, MiniMessage::isValid(...))) {
                    $fail(__('dashboard.items.text_format'));
                }
            }],
        ];
        if ($this->hasOrigin($kind)) {
            $rules['countries'] = ['array'];
            $rules['countries.*'] = ['integer', 'distinct', 'exists:countries,id'];
        }
        if ($isNew) {
            $rules['key'] = ['required', 'string', 'max:80', 'regex:'.ChangeItems::KEY_PATTERN];
            $rules['kind'] = ['required', Rule::enum(ItemKind::class)->only(ItemKind::creatable())];
        }
        if ($kind->isPlaceable()) {
            $rules['area'] = ['nullable', 'in:street,plot'];
            if ($this->area !== '') {
                // The same limits as ItemPlacement in Cities.
                $rules['width'] = ['required', 'integer', 'between:1,5'];
                $rules['height'] = ['required', 'decimal:0,2', 'gt:0', 'max:3'];
            }
        }
        if ($kind === ItemKind::Food) {
            $rules += [
                'shelfLife' => ['required', 'integer', 'between:1,100000'],
                'unit' => ['required', Rule::in(array_keys(self::UNITS))],
                'normal' => ['required', 'decimal:0,2', 'gt:0', 'max:1000'],
                'fridge' => ['required', 'decimal:0,2', 'gt:0', 'lt:normal'],
                'freezer' => ['required', 'decimal:0,2', 'gt:0', 'lt:fridge'],
                'spoiled' => ['nullable', 'integer'],
            ];
        }
        if ($kind === ItemKind::Tool) {
            $rules += [
                'profession' => ['required', Rule::enum(Profession::class)->only(self::PROFESSIONS)],
                'level' => ['required', 'integer', 'between:1,1000'],
                'speed' => ['required', 'decimal:0,2', 'gt:0', 'max:100'],
                'reward' => ['boolean'],
            ];
        }

        $names = [];
        foreach (array_keys($rules) as $field) {
            $names[$field] = __('dashboard.items.fields.'.strtok($field, '.'));
        }
        $this->validate($rules, [
            'key.regex' => __('dashboard.items.key_format'),
            'material.in' => __('dashboard.items.material_unknown'),
            'model.regex' => __('dashboard.items.model_format'),
            'fridge.lt' => __('dashboard.items.fridge_faster'),
            'freezer.lt' => __('dashboard.items.freezer_faster'),
        ], $names);
    }

    /** @return list<string> without empty lines at the end */
    private function loreLines(): array
    {
        $lore = rtrim(str_replace("\r\n", "\n", $this->lore));

        return $lore === '' ? [] : array_map(rtrim(...), explode("\n", $lore));
    }

    /** Companies never sell cards and cash. */
    private function hasOrigin(ItemKind $kind): bool
    {
        return $kind !== ItemKind::Card && $kind !== ItemKind::Cash;
    }

    private function percentage(int|float $rate): string
    {
        return (string) round($rate * 100, 2);
    }

    private function item(): ?Item
    {
        return $this->itemId === null ? null : Item::query()->findOrFail($this->itemId);
    }
};

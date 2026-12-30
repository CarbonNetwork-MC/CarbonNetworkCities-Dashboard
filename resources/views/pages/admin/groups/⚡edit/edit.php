<?php

use App\Actions\Shop\SaveItemGroup;
use App\Actions\World\ChangeWorld;
use App\Enums\DashboardPermission;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Support\Money;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates an item group, or changes one. */
new class extends Component
{
    private const NEW_ROW = ['item_id' => '', 'base_price' => '', 'is_sellable' => true];

    /** Is null for a new group. */
    #[Locked]
    public ?int $groupId = null;

    public string $name = '';

    /** @var list<array{item_id: string, base_price: string, is_sellable: bool}> */
    public array $rows = [self::NEW_ROW];

    public function mount(?int $group = null): void
    {
        $this->groupId = $group;
        $current = $this->group();
        if ($current !== null) {
            $this->name = $current->name;
            $this->rows = array_values($current->items()->orderBy('items.id')->get()->map(fn (Item $item): array => [
                'item_id' => (string) $item->id,
                'base_price' => number_format((float) $item->pivot->base_price, 2, '.', ''),
                'is_sellable' => (bool) $item->pivot->is_sellable,
            ])->all());
        }
    }

    public function addRow(): void
    {
        $this->rows[] = self::NEW_ROW;
    }

    public function removeRow(int $index): void
    {
        unset($this->rows[$index]);
        $this->rows = array_values($this->rows);
        $this->resetErrorBag();
    }

    public function save(SaveItemGroup $saveItemGroup): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        $this->name = trim($this->name);
        foreach ($this->rows as $index => $row) {
            $this->rows[$index]['base_price'] = Money::normalize((string) ($row['base_price'] ?? ''));
        }
        $this->validate([
            'name' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'rows' => ['required', 'array', 'max:500'],
            'rows.*.item_id' => ['required', 'integer', 'distinct'],
            'rows.*.base_price' => ['required', 'regex:'.Money::PRICE_PATTERN],
            'rows.*.is_sellable' => ['boolean'],
        ], [
            'rows.*.base_price.regex' => __('dashboard.bank.amount_format'),
            'rows.required' => __('dashboard.shop.group_empty'),
        ], [
            'name' => __('dashboard.lists.name'),
            'rows.*.item_id' => __('dashboard.shop.item'),
            'rows.*.base_price' => __('dashboard.shop.base_price'),
        ]);

        $items = [];
        foreach ($this->rows as $row) {
            $items[(int) $row['item_id']] = ['base_price' => $row['base_price'], 'is_sellable' => (bool) $row['is_sellable']];
        }
        if ($saveItemGroup->handle(auth()->user(), $this->groupId, $this->name, $items)) {
            Toaster::success(__('dashboard.shop.group_saved'));
        } else {
            Toaster::info(__('dashboard.companies.nothing_changed'));
        }
        $this->redirectRoute('admin.groups.index');
    }

    public function delete(SaveItemGroup $saveItemGroup): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        abort_if($this->groupId === null, 404);
        $saveItemGroup->delete(auth()->user(), $this->groupId);
        Toaster::success(__('dashboard.shop.group_deleted'));
        $this->redirectRoute('admin.groups.index');
    }

    public function render()
    {
        $group = $this->group();
        $current = $group?->items()->pluck('items.id')->all() ?? [];

        return $this->view([
            'group' => $group,
            'items' => Item::query()->get()
                ->filter(fn (Item $item): bool => $item->isGrantable() || in_array($item->id, $current, true))
                ->sortBy(fn (Item $item) => $item->plainName()),
        ])->title($group->name ?? __('dashboard.shop.new_group'));
    }

    private function group(): ?ItemGroup
    {
        return $this->groupId === null ? null : ItemGroup::query()->findOrFail($this->groupId);
    }
};

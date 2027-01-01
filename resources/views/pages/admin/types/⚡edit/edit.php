<?php

use App\Actions\Companies\SaveCompanyType;
use App\Actions\World\ChangeWorld;
use App\Enums\CompanyFunction;
use App\Enums\DashboardPermission;
use App\Enums\PlotType;
use App\Models\CompanyType;
use App\Models\ItemCategory;
use App\Support\Money;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Creates a type of company, or changes one. */
new class extends Component
{
    /** Is null for a new type. */
    #[Locked]
    public ?int $typeId = null;

    public string $code = '';

    public string $name = '';

    public string $fee = '0.00';

    public bool $isRequestable = false;

    public bool $sellsEverything = false;

    /** @var list<string> */
    public array $plotTypes = [];

    /** @var list<int|string> */
    public array $categories = [];

    public function mount(?int $type = null): void
    {
        $this->typeId = $type;
        $current = $this->type();
        if ($current !== null) {
            $this->code = $current->code;
            $this->name = $current->name;
            $this->fee = $current->fee;
            $this->isRequestable = $current->is_requestable;
            $this->sellsEverything = $current->sells_everything;
            $this->plotTypes = $current->plot_types;
            $this->categories = $current->categories->modelKeys();
        }
    }

    public function save(SaveCompanyType $saveCompanyType): void
    {
        $this->authorize(DashboardPermission::ManageCompanyTypes->value);
        $this->code = mb_strtoupper(trim($this->code));
        $this->name = trim($this->name);
        $this->fee = Money::normalize($this->fee);
        $this->validate([
            ...($this->typeId === null ? ['code' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9_]+$/D']] : []),
            'name' => ['required', 'string', 'max:'.ChangeWorld::MAX_NAME_LENGTH, 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
            'fee' => ['required', 'regex:'.Money::PRICE_PATTERN],
            'plotTypes' => ['required', 'array'],
            'plotTypes.*' => ['distinct', Rule::enum(PlotType::class)],
            'categories' => ['array'],
            'categories.*' => ['integer', 'distinct', 'exists:item_categories,id'],
        ], [
            'code.regex' => __('dashboard.types.code_format'),
            'fee.regex' => __('dashboard.bank.amount_format'),
            'plotTypes.required' => __('dashboard.types.plot_type_needed'),
        ], [
            'code' => __('dashboard.types.code'), 'name' => __('dashboard.lists.name'), 'fee' => __('dashboard.applications.fee'),
        ]);

        $changed = $saveCompanyType->handle(auth()->user(), $this->typeId, $this->code, [
            'name' => $this->name, 'fee' => $this->fee, 'is_requestable' => $this->isRequestable,
            'sells_everything' => $this->sellsEverything,
            // Always the same order, so the audit log only shows real changes.
            'plot_types' => array_values(array_intersect(array_column(PlotType::cases(), 'value'), $this->plotTypes)),
        ], array_map(intval(...), $this->categories));
        if ($changed) {
            Toaster::success(__('dashboard.lists.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->redirectRoute('admin.types.index');
    }

    public function render()
    {
        $type = $this->type();
        $title = $type->name ?? __('dashboard.types.create');

        return $this->view([
            'type' => $type,
            'title' => $title,
            'canBeRequested' => $type === null || $type->function->isForPlayers(),
            'sellsNothing' => $type?->function === CompanyFunction::Holding,
            'allPlotTypes' => PlotType::cases(),
            'allCategories' => ItemCategory::query()->orderBy('display_name')->get(),
        ])->title($title);
    }

    private function type(): ?CompanyType
    {
        return $this->typeId === null ? null : CompanyType::query()->findOrFail($this->typeId);
    }
};

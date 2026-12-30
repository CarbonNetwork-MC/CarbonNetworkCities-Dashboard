<?php

use App\Actions\Shop\ChangeProducts;
use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Support\Money;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets staff decide what a company sells. */
new class extends Component
{
    #[Locked]
    public int $companyId;

    public string $itemId = '';

    public string $basePrice = '';

    public bool $isSellable = true;

    public string $groupId = '';

    public function mount(int $company): void
    {
        $this->companyId = $company;
    }

    public function add(ChangeProducts $changeProducts): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        $this->basePrice = Money::normalize($this->basePrice);
        $this->validate([
            'itemId' => ['required', 'integer'],
            'basePrice' => ['required', 'regex:'.Money::PRICE_PATTERN],
        ], ['basePrice.regex' => __('dashboard.bank.amount_format')], [
            'itemId' => __('dashboard.shop.item'), 'basePrice' => __('dashboard.shop.base_price'),
        ]);
        $changeProducts->add(auth()->user(), $this->companyId, (int) $this->itemId, $this->basePrice, $this->isSellable);

        Toaster::success(trans_choice('dashboard.shop.products_added', 1));
        $this->reset('itemId', 'basePrice', 'isSellable');
    }

    public function addGroup(ChangeProducts $changeProducts): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        $this->validate(['groupId' => ['required', 'integer']], attributes: ['groupId' => __('dashboard.shop.group')]);
        $added = $changeProducts->addGroup(auth()->user(), $this->companyId, (int) $this->groupId);

        if ($added > 0) {
            Toaster::success(trans_choice('dashboard.shop.products_added', $added));
        } else {
            Toaster::info(__('dashboard.shop.group_nothing_added'));
        }
        $this->reset('groupId');
    }

    public function render()
    {
        $company = Company::query()->findOrFail($this->companyId);
        $products = $company->products()->with('item')->get()->sortBy(fn ($product) => $product->item->plainName());

        return $this->view([
            'company' => $company,
            'products' => $products,
            'canManage' => auth()->user()->can(DashboardPermission::ManageProducts->value),
            'items' => Item::query()->whereNotIn('id', $products->pluck('item_id'))->get()
                ->filter->isGrantable()->sortBy(fn (Item $item) => $item->plainName()),
            'groups' => ItemGroup::query()->withCount('items')->orderBy('name')->get(),
        ])->title(__('dashboard.shop.products').': '.$company->name);
    }
};

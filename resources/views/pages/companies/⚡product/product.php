<?php

use App\Actions\Shop\ManageStock;
use App\Actions\Shop\Shop;
use App\Actions\World\ChangeWorld;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Player;
use App\Support\Money;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Masmerise\Toaster\Toaster;

/** Lets the owner and managers change the price and stock of a product. */
new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $companyId;

    #[Locked]
    public string $productId;

    public string $price = '';

    public string $preferred = '';

    public string $warning = '';

    public string $critical = '';

    /** Empty for no limit. */
    public string $maxPerOrder = '';

    public string $change = 'add';

    public string $quantity = '';

    public string $note = '';

    public function mount(string $company, string $product): void
    {
        $this->companyId = $company;
        $this->productId = $product;
        $current = $this->product();
        $this->price = $current->price;
        $this->preferred = (string) $current->preferred_stock;
        $this->warning = (string) $current->warning_stock;
        $this->critical = (string) $current->critical_stock;
        $this->maxPerOrder = (string) $current->max_per_order;
    }

    public function save(ManageStock $manageStock): void
    {
        $this->price = Money::normalize($this->price);
        $limit = ['required', 'integer', 'between:0,'.Shop::MAX_STOCK];
        $this->validate([
            'price' => ['required', 'regex:'.Money::PRICE_PATTERN],
            'preferred' => $limit,
            'warning' => $limit,
            'critical' => [...$limit, 'lte:warning'],
            'maxPerOrder' => ['nullable', 'integer', 'between:1,'.Shop::MAX_STOCK],
        ], [
            'price.regex' => __('dashboard.bank.amount_format'),
            'critical.lte' => __('dashboard.shop.critical_too_high'),
        ], [
            'price' => __('dashboard.shop.price'), 'preferred' => __('dashboard.shop.preferred'),
            'warning' => __('dashboard.shop.warning'), 'critical' => __('dashboard.shop.critical'),
            'maxPerOrder' => __('dashboard.wholesale.max_per_order'),
        ]);
        $manageStock->saveSettings(
            $this->player(), (int) $this->companyId, (int) $this->productId, $this->price,
            (int) $this->preferred, (int) $this->warning, (int) $this->critical,
            $this->maxPerOrder === '' ? null : (int) $this->maxPerOrder,
        );
        Toaster::success(__('dashboard.companies.saved'));
    }

    public function changeStock(ManageStock $manageStock): void
    {
        $this->note = trim($this->note);
        $this->validate([
            'change' => ['required', 'in:add,take'],
            'quantity' => ['required', 'integer', 'between:1,'.Shop::MAX_STOCK],
            'note' => ['nullable', 'string', 'max:100', 'regex:'.ChangeWorld::DISPLAY_NAME_PATTERN],
        ], ['note.regex' => __('dashboard.shop.note_format')], [
            'change' => __('dashboard.bank.change'), 'quantity' => __('dashboard.shop.quantity'), 'note' => __('dashboard.shop.note'),
        ]);
        $manageStock->change(
            $this->player(), (int) $this->companyId, (int) $this->productId, $this->change === 'add',
            (int) $this->quantity, $this->note === '' ? null : $this->note,
        );
        Toaster::success(__('dashboard.shop.stock_changed'));
        $this->reset('change', 'quantity', 'note');
        $this->resetPage();
    }

    public function render()
    {
        $product = $this->product();
        $canAdd = $product->company->isSourceOf($product->item);
        if (! $canAdd) {
            $this->change = 'take';
        }

        return $this->view([
            'company' => $product->company,
            'product' => $product,
            'canAdd' => $canAdd,
            'history' => $product->company->stockChanges()->where('item_id', $product->item_id)->with('player')
                ->orderByDesc('id')->simplePaginate(15),
        ])->title($product->item->plainName());
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }

    private function product(): CompanyProduct
    {
        return Company::query()->managedBy($this->player())->findOrFail($this->companyId)
            ->products()->with(['item.countries', 'company'])->findOrFail($this->productId);
    }
};

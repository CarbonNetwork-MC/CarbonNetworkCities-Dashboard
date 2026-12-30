<?php

use App\Actions\Shop\ChangeProducts;
use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Support\Money;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    #[Locked]
    public int $companyId;

    #[Locked]
    public int $productId;

    public string $basePrice = '';

    public bool $isSellable = true;

    public function mount(int $company, int $product): void
    {
        $this->companyId = $company;
        $this->productId = $product;
        $current = $this->product();
        $this->basePrice = $current->base_price;
        $this->isSellable = $current->is_sellable;
    }

    public function save(ChangeProducts $changeProducts): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        $this->basePrice = Money::normalize($this->basePrice);
        $this->validate(
            ['basePrice' => ['required', 'regex:'.Money::PRICE_PATTERN]],
            ['basePrice.regex' => __('dashboard.bank.amount_format')], ['basePrice' => __('dashboard.shop.base_price')],
        );

        if ($changeProducts->change(auth()->user(), $this->companyId, $this->productId, $this->basePrice, $this->isSellable)) {
            Toaster::success(__('dashboard.companies.saved'));
        } else {
            Toaster::info(__('dashboard.companies.nothing_changed'));
        }
    }

    public function remove(ChangeProducts $changeProducts): void
    {
        $this->authorize(DashboardPermission::ManageProducts->value);
        $changeProducts->remove(auth()->user(), $this->companyId, $this->productId);
        Toaster::success(__('dashboard.shop.product_removed'));
        $this->redirectRoute('admin.companies.products', $this->companyId);
    }

    public function render()
    {
        $product = $this->product();

        return $this->view([
            'product' => $product,
            'company' => $product->company,
        ])->title($product->item->plainName());
    }

    private function product(): CompanyProduct
    {
        return Company::query()->findOrFail($this->companyId)->products()->with(['item', 'company'])->findOrFail($this->productId);
    }
};

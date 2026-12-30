<?php

use App\Actions\Shop\CreateSale;
use App\Actions\Shop\Shop;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Support\Money;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Lets everyone who works at a company start a sale. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    public string $customer = '';

    public string $search = '';

    /** @var array<int|string, string|null> by the ID of the product */
    public array $quantities = [];

    /** Stays the same for this sale, so a double click cannot store it twice. */
    #[Locked]
    public string $requestId = '';

    public function mount(string $company): void
    {
        $this->companyId = $company;
        $this->requestId = (string) Str::uuid();
    }

    public function save(CreateSale $createSale): void
    {
        $this->customer = trim($this->customer);
        $this->quantities = array_filter(
            $this->quantities, fn (mixed $quantity): bool => ! in_array($quantity, [null, '', '0', 0], true),
        );
        $this->validate([
            'customer' => ['required', 'string', 'max:16'],
            'quantities' => ['required', 'array'],
            'quantities.*' => ['integer', 'between:1,'.Shop::MAX_STOCK],
        ], ['quantities.required' => __('dashboard.shop.nothing_chosen')], [
            'customer' => __('dashboard.shop.customer_name'), 'quantities.*' => __('dashboard.shop.quantity'),
        ]);

        $sale = $createSale->handle(
            auth()->user()->accountLink->player, (int) $this->companyId, $this->customer,
            array_map(intval(...), $this->quantities), $this->requestId,
        );
        $this->redirectRoute('companies.sale', [$this->companyId, $sale->id]);
    }

    public function render()
    {
        $company = Company::query()->workedAtBy(auth()->user()->accountLink->player)->findOrFail($this->companyId);
        $products = $company->products()->with('item')->get()
            ->filter(fn (CompanyProduct $product): bool => $product->canBeSold())
            ->sortBy(fn (CompanyProduct $product) => $product->item->plainName());
        // CreateSale calculates it again. Text that is not a whole number counts as zero until it is sent.
        $total = $products->sum(function (CompanyProduct $product): int {
            $quantity = filter_var($this->quantities[$product->id] ?? 0, FILTER_VALIDATE_INT, [
                'options' => ['default' => 0, 'min_range' => 0, 'max_range' => Shop::MAX_STOCK],
            ]);

            return Money::toCents($product->price) * $quantity;
        });

        return $this->view([
            'company' => $company,
            'hasProducts' => $products->isNotEmpty(),
            // A product with a quantity stays visible while searching.
            'products' => $products->filter(fn (CompanyProduct $product): bool => $this->search === ''
                || ! empty($this->quantities[$product->id])
                || Str::contains($product->item->plainName(), $this->search, ignoreCase: true)),
            'total' => Money::fromCents($total),
        ])->title(__('dashboard.shop.new_sale'));
    }
};

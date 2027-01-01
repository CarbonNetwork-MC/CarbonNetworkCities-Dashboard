<?php

use App\Actions\Shop\Shop;
use App\Actions\Wholesale\PlaceOrders;
use App\Enums\CompanyFunction;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets the owner and managers compare wholesalers and order the products that their company sells. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    public string $search = '';

    /** @var array<int|string, string|null> by the ID of the product of the wholesaler */
    public array $quantities = [];

    /** Stays the same for this form, so a double click cannot order twice. */
    #[Locked]
    public string $requestId = '';

    public function mount(string $company): void
    {
        $this->companyId = $company;
        $this->requestId = (string) Str::uuid();
    }

    /** @param  string  $total  what the page showed when the user clicked */
    public function save(string $total, PlaceOrders $placeOrders): void
    {
        $this->quantities = array_filter(
            $this->quantities, fn (mixed $quantity): bool => ! in_array($quantity, [null, '', '0', 0], true),
        );
        $this->validate([
            'quantities' => ['required', 'array'],
            'quantities.*' => ['integer', 'between:1,'.Shop::MAX_STOCK],
        ], ['quantities.required' => __('dashboard.shop.nothing_chosen')], ['quantities.*' => __('dashboard.shop.quantity')]);

        $orders = $placeOrders->handle(
            auth()->user()->accountLink->player, (int) $this->companyId, array_map(intval(...), $this->quantities), $total, $this->requestId,
        );
        Toaster::success(trans_choice('dashboard.wholesale.ordered', $orders->count()));
        $this->redirectRoute('companies.orders', $this->companyId);
    }

    public function render()
    {
        $company = Company::query()->managedBy(auth()->user()->accountLink->player)->findOrFail($this->companyId);
        $own = $company->products()->with('item')->get()->keyBy('item_id');
        $offers = CompanyProduct::query()->with(['item', 'company'])->whereIn('item_id', $own->keys())
            ->whereKeyNot($own->modelKeys())
            ->whereHas('company', fn (Builder $query) => $query->withFunction(CompanyFunction::Wholesale))
            ->get()->filter(fn (CompanyProduct $offer): bool => $offer->canBeSold());
        // PlaceOrders calculates it again. Text that is not a whole number counts as zero until it is sent.
        $totals = $offers->groupBy('company.name')->map(fn (Collection $offers): int => $offers->sum(
            fn (CompanyProduct $offer): int => Money::toCents($offer->price) * filter_var(
                $this->quantities[$offer->id] ?? 0, FILTER_VALIDATE_INT,
                ['options' => ['default' => 0, 'min_range' => 0, 'max_range' => Shop::MAX_STOCK]],
            ),
        ))->filter()->sortKeys();

        return $this->view([
            'company' => $company,
            'own' => $own,
            'hasOffers' => $offers->isNotEmpty(),
            // A product with a quantity stays visible while searching.
            'offers' => $offers->groupBy('item_id')
                ->filter(fn (Collection $offers, int $itemId): bool => $this->search === ''
                    || $offers->contains(fn (CompanyProduct $offer): bool => ! empty($this->quantities[$offer->id]))
                    || Str::contains($own[$itemId]->item->plainName(), $this->search, ignoreCase: true))
                ->sortBy(fn (Collection $offers, int $itemId) => $own[$itemId]->item->plainName())
                ->map(fn (Collection $offers) => $offers->sortBy([
                    fn (CompanyProduct $a, CompanyProduct $b): int => Money::toCents($a->price) <=> Money::toCents($b->price),
                    fn (CompanyProduct $a, CompanyProduct $b): int => $a->company->name <=> $b->company->name,
                ])),
            'totals' => $totals->map(fn (int $cents): string => Money::fromCents($cents)),
            'total' => Money::fromCents($totals->sum()),
            'balance' => $company->bankAccounts()->orderBy('id')->firstOrFail()->balance,
        ])->title(__('dashboard.wholesale.new_order'));
    }
};

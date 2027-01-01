<?php

use App\Actions\Shop\Shop;
use App\Actions\Wholesale\PlaceOrders;
use App\Enums\CompanyFunction;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Plot;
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

    /** The ID of a country, or empty for all of them. */
    public string $country = '';

    /** @var array<int|string, string|null> by the ID of the product of the wholesaler */
    public array $quantities = [];

    /** @var array<int|string, string|null> who receives the order, by the ID of the wholesaler; empty to collect it there */
    public array $receivers = [];

    /** @var array<int|string, string|null> the plot where the order is brought to, by the ID of the wholesaler; empty to collect it */
    public array $plots = [];

    /** Stays the same for this form, so a double click cannot order twice. */
    #[Locked]
    public string $requestId = '';

    public function mount(string $company): void
    {
        $this->companyId = $company;
        $this->requestId = (string) Str::uuid();
    }

    /** Another company hands over the order now, so the buyer chooses again whether it is brought. */
    public function updatedReceivers(mixed $value, ?string $wholesalerId = null): void
    {
        unset($this->plots[$wholesalerId]);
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
            'receivers.*' => ['nullable', 'integer'],
            'plots.*' => ['nullable', 'integer'],
        ], ['quantities.required' => __('dashboard.shop.nothing_chosen')], ['quantities.*' => __('dashboard.shop.quantity')]);

        $orders = $placeOrders->handle(
            auth()->user()->accountLink->player, (int) $this->companyId, array_map(intval(...), $this->quantities), $total, $this->requestId,
            array_map(intval(...), array_filter($this->receivers)), array_map(intval(...), array_filter($this->plots)),
        );
        Toaster::success(trans_choice('dashboard.wholesale.ordered', $orders->count()));
        $this->redirectRoute('companies.orders', $this->companyId);
    }

    public function render()
    {
        $company = Company::query()->managedBy(auth()->user()->accountLink->player)->findOrFail($this->companyId);
        $own = $company->products()->with('item')->get()->keyBy('item_id');
        $offers = CompanyProduct::query()->with(['item', 'company.country'])->whereIn('item_id', $own->keys())
            ->whereKeyNot($own->modelKeys())
            ->whereHas('company', fn (Builder $query) => $query->withFunction(CompanyFunction::Wholesale))
            ->get()->filter(fn (CompanyProduct $offer): bool => $offer->canBeSold());
        $receivers = Company::query()->receivesFor($company)->orderBy('delivery_fee')->orderBy('name')->get()->keyBy('id');
        // PlaceOrders calculates it again. Text that is not a whole number counts as zero until it is sent.
        $orders = $offers->groupBy('company_id')->map(function (Collection $offers, int $wholesalerId) use ($company, $receivers): array {
            $wholesaler = $offers->firstOrFail()->company;
            $isAbroad = $wholesaler->isAbroadFrom($company);
            $receiver = $isAbroad ? $receivers->get((int) ($this->receivers[$wholesalerId] ?? 0)) : null;
            $plots = $company->plotsFor($receiver ?? $wholesaler);
            $isBrought = $plots->contains(fn (Plot $plot): bool => (string) $plot->id === ($this->plots[$wholesalerId] ?? ''));

            return [
                'name' => $wholesaler->name,
                'country' => $isAbroad ? $wholesaler->country?->name : null,
                'fee' => $receiver === null ? 0 : Money::toCents((string) $receiver->delivery_fee),
                'giver' => ($receiver ?? $wholesaler)->name,
                'plots' => $plots,
                'shopFee' => $isBrought ? Money::toCents((string) ($receiver ?? $wholesaler)->shop_delivery_fee) : 0,
                'items' => $offers->sum(fn (CompanyProduct $offer): int => Money::toCents($offer->price) * filter_var(
                    $this->quantities[$offer->id] ?? 0, FILTER_VALIDATE_INT,
                    ['options' => ['default' => 0, 'min_range' => 0, 'max_range' => Shop::MAX_STOCK]],
                )),
            ];
        })->filter(fn (array $order): bool => $order['items'] > 0)->sortBy('name');
        $countries = $offers->pluck('company.country')->filter()->unique('id')->sortBy('name');

        return $this->view([
            'company' => $company,
            'own' => $own,
            'hasOffers' => $offers->isNotEmpty(),
            // A product with a quantity stays visible while searching.
            'offers' => $offers
                ->filter(fn (CompanyProduct $offer): bool => $this->country === '' || ! empty($this->quantities[$offer->id])
                    || (string) $offer->company->country_id === $this->country)
                ->groupBy('item_id')
                ->filter(fn (Collection $offers, int $itemId): bool => $this->search === ''
                    || $offers->contains(fn (CompanyProduct $offer): bool => ! empty($this->quantities[$offer->id]))
                    || Str::contains($own[$itemId]->item->plainName(), $this->search, ignoreCase: true))
                ->sortBy(fn (Collection $offers, int $itemId) => $own[$itemId]->item->plainName())
                ->map(fn (Collection $offers) => $offers->sortBy([
                    fn (CompanyProduct $a, CompanyProduct $b): int => Money::toCents($a->price) <=> Money::toCents($b->price),
                    fn (CompanyProduct $a, CompanyProduct $b): int => $a->company->name <=> $b->company->name,
                ])),
            'countries' => $countries,
            'orders' => $orders,
            'possibleReceivers' => $receivers,
            'days' => $company->country->delivery_days ?? 1,
            'total' => Money::fromCents($orders->sum('items') + $orders->sum('fee') + $orders->sum('shopFee')),
            'balance' => $company->bankAccounts()->orderBy('id')->firstOrFail()->balance,
        ])->title(__('dashboard.wholesale.new_order'));
    }
};

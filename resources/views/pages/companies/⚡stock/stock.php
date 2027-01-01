<?php

use App\Actions\Shop\ManageStock;
use App\Actions\Shop\Shop;
use App\Models\Company;
use App\Models\Player;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Lets the owner and managers count the stock of all products at once. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    /** @var array<int, int> the stock that the form started with, by the ID of the product */
    #[Locked]
    public array $current = [];

    /** @var array<int|string, mixed> by the ID of the product */
    public array $counts = [];

    public function mount(string $company): void
    {
        $this->companyId = $company;
        $this->current = $this->stock();
        $this->counts = array_map(strval(...), $this->current);
    }

    public function save(ManageStock $manageStock): void
    {
        $this->counts = array_intersect_key($this->counts, $this->current);
        $this->validate(
            ['counts.*' => ['required', 'integer', 'between:0,'.Shop::MAX_STOCK]],
            attributes: ['counts.*' => __('dashboard.shop.stock')],
        );
        try {
            $changed = $manageStock->count(
                $this->player(), (int) $this->companyId, $this->current, array_map(intval(...), $this->counts),
            );
        } catch (ValidationException $exception) {
            // The next try starts from the stock that the error shows.
            $this->current = array_intersect_key($this->stock(), $this->current);

            throw $exception;
        }
        if ($changed === 0) {
            Toaster::info(__('dashboard.companies.nothing_changed'));

            return;
        }
        Toaster::success(__('dashboard.shop.stock_changed'));
        $this->redirectRoute('companies.products', $this->companyId);
    }

    public function render()
    {
        $company = $this->company();

        return $this->view([
            'company' => $company,
            'products' => $company->products()->with('item.countries')->whereKey(array_keys($this->current))->get()
                ->sortBy(fn ($product) => $product->item->plainName()),
        ])->title(__('dashboard.shop.update_stock').': '.$company->name);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }

    private function company(): Company
    {
        return Company::query()->managedBy($this->player())->findOrFail($this->companyId);
    }

    /** @return array<int, int> */
    private function stock(): array
    {
        return $this->company()->products()->pluck('stock', 'id')->all();
    }
};

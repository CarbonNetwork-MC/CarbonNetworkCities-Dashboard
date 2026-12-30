<?php

use App\Models\Company;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Shows everyone who works at a company what it sells and what is in stock. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    public function mount(string $company): void
    {
        $this->companyId = $company;
    }

    public function render()
    {
        $player = auth()->user()->accountLink->player;
        $company = Company::query()->workedAtBy($player)->findOrFail($this->companyId);

        return $this->view([
            'company' => $company,
            'isManager' => $company->roleOf($player) !== 'employee',
            'products' => $company->products()->with('item')->get()->sortBy(fn ($product) => $product->item->plainName()),
        ])->title(__('dashboard.shop.products').': '.$company->name);
    }
};

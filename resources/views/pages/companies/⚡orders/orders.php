<?php

use App\Models\Company;
use App\Models\WholesaleOrder;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows the orders of a company at wholesalers, or as deliveries what this wholesaler prepares or receives for others. */
new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $companyId;

    #[Locked]
    public bool $deliveries = false;

    #[Url(except: 'open')]
    public string $status = 'open';

    public function mount(string $company, bool $deliveries = false): void
    {
        $this->companyId = $company;
        $this->deliveries = $deliveries;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    /** Everyone who works at a wholesaler sees its deliveries. Only the owner and managers see what a company buys. */
    public function render()
    {
        $player = auth()->user()->accountLink->player;
        $companies = $this->deliveries ? Company::query()->workedAtBy($player) : Company::query()->managedBy($player);
        $company = $companies->findOrFail($this->companyId);
        $orders = $this->deliveries ? WholesaleOrder::query()->handledBy($company) : $company->purchases();

        return $this->view([
            'company' => $company,
            'orders' => $orders->with(['wholesaler', 'buyer', 'receiver', 'plot.region', 'driver'])
                ->when($this->status === 'open', fn (Builder $query) => $query->open())
                ->when($this->status === 'delivered', fn (Builder $query) => $query->whereNotNull('delivered_at'))
                ->when($this->status === 'cancelled', fn (Builder $query) => $query->whereNotNull('cancelled_at'))
                ->orderByDesc('id')->simplePaginate(25),
        ])->title(__($this->deliveries ? 'dashboard.wholesale.deliveries' : 'dashboard.wholesale.purchases').': '.$company->name);
    }
};

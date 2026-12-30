<?php

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Shows the owner and managers all sales, and employees their own. */
new class extends Component
{
    use WithPagination;

    #[Locked]
    public string $companyId;

    #[Url(except: 'all')]
    public string $status = 'all';

    public function mount(string $company): void
    {
        $this->companyId = $company;
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $player = auth()->user()->accountLink->player;
        $company = Company::query()->workedAtBy($player)->findOrFail($this->companyId);

        return $this->view([
            'company' => $company,
            'sales' => $company->sales()->with(['seller', 'customer'])
                ->when($company->roleOf($player) === 'employee', fn (Builder $query) => $query->where('seller_player_uuid', $player->uuid))
                ->when($this->status === 'open', fn (Builder $query) => $query->whereNull('paid_at')->whereNull('cancelled_at'))
                ->when($this->status === 'paid', fn (Builder $query) => $query->whereNotNull('paid_at'))
                ->when($this->status === 'cancelled', fn (Builder $query) => $query->whereNotNull('cancelled_at'))
                ->orderByDesc('id')->simplePaginate(25),
        ])->title(__('dashboard.shop.sales').': '.$company->name);
    }
};

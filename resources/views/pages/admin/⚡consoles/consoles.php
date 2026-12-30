<?php

use App\Actions\Bank\SetPinConsoleActive;
use App\Enums\DashboardPermission;
use App\Models\PinConsole;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setActive(int $consoleId, bool $active, SetPinConsoleActive $setPinConsoleActive): void
    {
        $this->authorize(DashboardPermission::ManagePinConsoles->value);
        if ($setPinConsoleActive->handle(auth()->user(), $consoleId, $active)) {
            Toaster::success(__('dashboard.bank.consoles.'.($active ? 'turned_on' : 'turned_off')));
        } else {
            Toaster::info(__('dashboard.companies.nothing_changed'));
        }
    }

    public function render()
    {
        return $this->view([
            'consoles' => PinConsole::query()
                ->with(['company', 'companyBankAccount', 'plot'])
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereHas('company', fn (Builder $query) => Search::contains($query, 'name', $this->search))
                    ->orWhereHas('plot', fn (Builder $query) => Search::contains($query, 'code', $this->search))))
                ->orderBy('id')
                ->simplePaginate(25),
        ])->title(__('dashboard.bank.consoles.title'));
    }
};

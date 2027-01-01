<?php

use App\Enums\DashboardPermission;
use App\Models\Company;
use App\Models\CompanyType;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: 'open')]
    public string $status = 'open';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'companies' => Company::query()
                ->with(['owner', 'type', 'country'])->withCount(['employees', 'plots'])
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => Search::contains($query, 'name', $this->search))
                    ->orWhere(fn (Builder $query) => Search::contains($query, 'coc_number', $this->search))
                    ->orWhereHas('owner', fn (Builder $query) => Search::contains($query, 'username', $this->search))
                    ->orWhereHas('employees', fn (Builder $query) => Search::contains($query, 'username', $this->search))))
                ->when($this->status === 'open', fn (Builder $query) => $query->whereNull('closed_at'))
                ->when($this->status === 'closed', fn (Builder $query) => $query->whereNotNull('closed_at'))
                ->when($this->type === 'none', fn (Builder $query) => $query->whereNull('company_type_id'))
                ->when(ctype_digit($this->type), fn (Builder $query) => $query->where('company_type_id', $this->type))
                ->orderBy('name')
                ->simplePaginate(25),
            'types' => CompanyType::query()->orderBy('name')->get(),
            'canManage' => auth()->user()->can(DashboardPermission::ManageCompanies->value),
        ])->title(__('dashboard.companies.title'));
    }
};

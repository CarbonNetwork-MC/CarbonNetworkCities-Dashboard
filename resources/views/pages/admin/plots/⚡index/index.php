<?php

use App\Enums\PlotType;
use App\Models\Plot;
use App\Models\Region;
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
    public string $region = '';

    #[Url(except: '')]
    public string $type = '';

    #[Url(except: '')]
    public string $owner = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'plots' => Plot::query()
                ->with(['region', 'owner', 'ownerCompany'])->withCount('members')
                ->when($this->search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where(fn (Builder $query) => Search::contains($query, 'code', $this->search))
                    ->orWhere(fn (Builder $query) => Search::contains($query, 'name', $this->search))
                    ->orWhereHas('owner', fn (Builder $query) => Search::contains($query, 'username', $this->search))
                    ->orWhereHas('ownerCompany', fn (Builder $query) => Search::contains($query, 'name', $this->search))))
                ->when($this->region !== '', fn (Builder $query) => $query->where('region_id', $this->region))
                ->when($this->type !== '', fn (Builder $query) => $query->where('type', $this->type))
                ->when($this->owner === 'player', fn (Builder $query) => $query->whereNotNull('owner_player_uuid'))
                ->when($this->owner === 'company', fn (Builder $query) => $query->whereNotNull('owner_company_id'))
                ->when($this->owner === 'none', fn (Builder $query) => $query
                    ->whereNull('owner_player_uuid')->whereNull('owner_company_id'))
                ->orderBy('code')
                ->simplePaginate(25),
            'regions' => Region::query()->orderBy('display_name')->pluck('display_name', 'id'),
            'types' => PlotType::cases(),
        ])->title(__('dashboard.world.plots.title'));
    }
};

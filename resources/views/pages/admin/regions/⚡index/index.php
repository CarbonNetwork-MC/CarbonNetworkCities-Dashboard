<?php

use App\Models\City;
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
    public string $city = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'regions' => Region::query()
                ->with('city')->withCount('plots')
                ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                    Search::contains($query, 'display_name', $this->search);
                    $query->orWhere(fn (Builder $query) => Search::contains($query, 'name', $this->search));
                }))
                ->when($this->city !== '', fn (Builder $query) => $query->where('city_id', $this->city))
                ->orderBy('display_name')->orderBy('id')
                ->simplePaginate(25),
            'cities' => City::query()->orderBy('display_name')->pluck('display_name', 'id'),
        ])->title(__('dashboard.world.regions.title'));
    }
};

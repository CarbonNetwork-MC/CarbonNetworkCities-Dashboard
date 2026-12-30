<?php

use App\Models\City;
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

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            'cities' => City::query()
                ->with('country')->withCount('regions')
                ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                    Search::contains($query, 'display_name', $this->search);
                    $query->orWhere(fn (Builder $query) => Search::contains($query, 'name', $this->search));
                }))
                ->orderBy('display_name')->orderBy('id')
                ->simplePaginate(25),
        ])->title(__('dashboard.world.cities.title'));
    }
};

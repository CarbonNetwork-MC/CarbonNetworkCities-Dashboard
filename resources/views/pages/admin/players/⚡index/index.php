<?php

use App\Models\Country;
use App\Models\Player;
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
    public string $country = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'country'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $hasOldName = fn ($query) => Search::contains($query, 'past_username', $this->search);

        return $this->view([
            'players' => Player::query()
                ->with(['country', 'language'])
                ->when($this->search !== '', fn (Builder $query) => $query
                    ->with(['pastUsernames' => fn ($query) => $hasOldName($query->getQuery())])
                    ->where(function (Builder $query) use ($hasOldName): void {
                        Search::contains($query, 'username', $this->search);
                        $query->orWhereHas('pastUsernames', $hasOldName);
                    }))
                ->when($this->country !== '', fn (Builder $query) => $query->where('country_id', $this->country))
                ->orderByDesc('last_login')->orderBy('uuid')
                ->simplePaginate(25),
            'countries' => Country::query()->orderBy('name')->pluck('name', 'id'),
        ])->title(__('dashboard.players.title'));
    }
};

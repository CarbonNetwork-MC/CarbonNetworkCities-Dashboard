<?php

use App\Models\Role;
use App\Models\User;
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
    public string $role = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'role'], true)) {
            $this->resetPage();
        }
    }

    public function render()
    {
        return $this->view([
            'users' => User::query()
                ->with(['accountLink.player', 'roles'])
                ->when($this->search !== '', fn (Builder $query) => $query->where(function (Builder $query): void {
                    Search::contains($query, 'name', $this->search);
                    $query->orWhere(fn (Builder $query) => Search::contains($query, 'email', $this->search))
                        ->orWhereHas('accountLink.player', fn (Builder $query) => Search::contains($query, 'username', $this->search));
                }))
                ->when($this->role !== '', fn (Builder $query) => $query->whereHas(
                    'roles',
                    fn (Builder $query) => $query->where('name', $this->role),
                ))
                ->orderBy('name')->orderBy('uuid')
                ->simplePaginate(25),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
        ])->title(__('dashboard.users.title'));
    }
};

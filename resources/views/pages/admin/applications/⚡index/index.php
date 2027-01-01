<?php

use App\Enums\ApplicationStatus;
use App\Models\CompanyApplication;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(except: 'pending')]
    public string $status = 'pending';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return $this->view([
            // The oldest one waits longest.
            'applications' => CompanyApplication::query()->with(['player', 'type', 'plot.region.city.country'])
                ->when($this->status !== 'all', fn (Builder $query) => $query->where('status', $this->status))
                ->orderBy('id', $this->status === 'pending' ? 'asc' : 'desc')->simplePaginate(25),
            'statuses' => [...array_column(ApplicationStatus::cases(), 'value'), 'all'],
        ])->title(__('dashboard.applications.title'));
    }
};

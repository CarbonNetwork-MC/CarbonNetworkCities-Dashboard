<?php

use App\Models\CompanyType;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

new class extends Component
{
    public function render()
    {
        return $this->view([
            'types' => CompanyType::query()
                ->withCount(['companies' => fn (Builder $query) => $query->whereNull('closed_at')])
                ->orderByDesc('is_requestable')->orderBy('name')->get(),
        ])->title(__('dashboard.types.title'));
    }
};

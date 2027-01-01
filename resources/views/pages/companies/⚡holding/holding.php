<?php

use App\Actions\Companies\ChangeHolding;
use App\Models\Company;
use App\Models\Player;
use App\Support\HoldingOverview;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows the owner and manager of a holding all its companies. Only the owner adds and removes companies. */
new class extends Component
{
    #[Locked]
    public string $holdingId;

    public string $companyId = '';

    public function mount(string $company): void
    {
        $this->holdingId = $company;
    }

    public function add(ChangeHolding $changeHolding): void
    {
        $this->validate(['companyId' => ['required', 'integer']], attributes: ['companyId' => __('dashboard.holding.company')]);
        $changeHolding->add($this->player(), (int) $this->holdingId, (int) $this->companyId);
        Toaster::success(__('dashboard.companies.saved'));
        $this->reset('companyId');
    }

    public function remove(ChangeHolding $changeHolding, int $companyId): void
    {
        $changeHolding->remove($this->player(), (int) $this->holdingId, $companyId);
        Toaster::success(__('dashboard.companies.saved'));
    }

    public function render()
    {
        $player = $this->player();
        $holding = Company::query()->managedBy($player)->with(['employees', 'type', 'country'])->findOrFail($this->holdingId);
        abort_unless($holding->isHolding(), 404);
        $isOwner = $holding->roleOf($player) === 'owner';

        return $this->view([
            'holding' => $holding,
            'isOwner' => $isOwner,
            'overview' => HoldingOverview::of($holding),
            'headquarters' => $holding->plots()->orderBy('code')->pluck('code')->implode(', '),
            'available' => $isOwner ? ChangeHolding::available($player)->orderBy('name')->get() : collect(),
        ])->title(__('dashboard.holding.title').': '.$holding->name);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};

<?php

use App\Actions\Shop\FinishSale;
use App\Models\Company;
use App\Models\Player;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows a sale and links it to the payment in the game. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    #[Locked]
    public string $saleId;

    public function mount(string $company, string $sale): void
    {
        $this->companyId = $company;
        $this->saleId = $sale;
    }

    public function pay(int $transactionId, FinishSale $finishSale): void
    {
        $finishSale->pay($this->player(), (int) $this->companyId, (int) $this->saleId, $transactionId);
        Toaster::success(__('dashboard.shop.sale_paid'));
    }

    public function cancel(FinishSale $finishSale): void
    {
        $finishSale->cancel($this->player(), (int) $this->companyId, (int) $this->saleId);
        Toaster::success(__('dashboard.shop.sale_cancelled'));
    }

    public function render()
    {
        $player = $this->player();
        $company = Company::query()->workedAtBy($player)->findOrFail($this->companyId);
        $sale = $company->sales()->with(['seller', 'customer', 'items.item', 'payment'])
            ->when($company->roleOf($player) === 'employee', fn (Builder $query) => $query->where('seller_player_uuid', $player->uuid))
            ->findOrFail($this->saleId);
        $isOpen = $sale->status() === 'open';

        return $this->view([
            'company' => $company,
            'sale' => $sale,
            'isOpen' => $isOpen,
            'payments' => $isOpen
                ? FinishSale::payments($company, $player, $sale)->with('player')->orderByDesc('id')->limit(10)->get()
                : collect(),
        ])->title(__('dashboard.shop.sale').' #'.$sale->id);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};

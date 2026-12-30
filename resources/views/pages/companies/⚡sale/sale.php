<?php

use App\Actions\Shop\FinishSale;
use App\Models\Company;
use App\Models\CompanyBankTransaction;
use App\Models\CompanySale;
use App\Models\Player;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows a sale and links it to the payment in the game. */
new class extends Component
{
    private const SHOWN_PAYMENTS = 10;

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
            'payments' => $isOpen ? $this->payments($company, $player, $sale) : collect(),
        ])->title(__('dashboard.shop.sale').' #'.$sale->id);
    }

    /**
     * Shows the newest payments of the customer first, and then those of others.
     *
     * @return Collection<int, array{id: int, amount: string, tip: string|null, details: string, otherPayer: string|null}>
     */
    private function payments(Company $company, Player $player, CompanySale $sale): Collection
    {
        $query = FinishSale::payments($company, $player, $sale)->with('player')->orderByDesc('id');
        $payments = $query->clone()->where(FinishSale::PAYER, $sale->customer_player_uuid)->limit(self::SHOWN_PAYMENTS)->get();
        $payments = $payments->concat(
            $query->whereKeyNot($payments->modelKeys())->limit(self::SHOWN_PAYMENTS - $payments->count())->get(),
        );
        $payers = Player::query()->whereIn('uuid', $payments->pluck('data.customer_player_uuid')->filter())->pluck('username', 'uuid');

        return $payments->map(function (CompanyBankTransaction $payment) use ($sale, $payers): array {
            $payer = $payment->data['customer_player_uuid'] ?? null;
            $tip = Money::toCents($payment->amount) - Money::toCents($sale->total);

            return [
                'id' => $payment->id,
                'amount' => $payment->amount,
                'tip' => $tip > 0 ? Money::fromCents($tip) : null,
                'details' => $payment->created_at?->format('d-m-Y H:i').' · '.($payment->player->username ?? '–'),
                'otherPayer' => $sale->customer_player_uuid === null || $payer === $sale->customer_player_uuid
                    ? null : $payers[$payer] ?? '–',
            ];
        });
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};

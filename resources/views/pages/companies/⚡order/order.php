<?php

use App\Actions\Wholesale\ChangeOrder;
use App\Models\Company;
use App\Models\Player;
use App\Models\WholesaleOrder;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows an order to the company that buys, the wholesaler or the receiver, with what that company can do now. */
new class extends Component
{
    #[Locked]
    public string $companyId;

    #[Locked]
    public string $orderId;

    public string $collector = '';

    public function mount(string $company, string $order): void
    {
        $this->companyId = $company;
        $this->orderId = $order;
    }

    public function markReady(ChangeOrder $changeOrder): void
    {
        $changeOrder->markReady($this->player(), (int) $this->companyId, (int) $this->orderId);
        Toaster::success(__('dashboard.wholesale.marked_ready'));
    }

    public function ship(ChangeOrder $changeOrder): void
    {
        $changeOrder->ship($this->player(), (int) $this->companyId, (int) $this->orderId);
        Toaster::success(__('dashboard.trade.shipped'));
    }

    public function take(ChangeOrder $changeOrder): void
    {
        $changeOrder->take($this->player(), (int) $this->companyId, (int) $this->orderId);
        Toaster::success(__('dashboard.delivery.taken'));
    }

    public function giveBack(ChangeOrder $changeOrder): void
    {
        $changeOrder->giveBack($this->player(), (int) $this->companyId, (int) $this->orderId);
        Toaster::success(__('dashboard.delivery.given_back'));
    }

    public function deliver(ChangeOrder $changeOrder): void
    {
        $this->validate(
            ['collector' => ['required', 'string']],
            attributes: ['collector' => __('dashboard.wholesale.collector')],
        );
        $changeOrder->deliver($this->player(), (int) $this->companyId, (int) $this->orderId, $this->collector);
        Toaster::success(__('dashboard.wholesale.delivered'));
    }

    public function cancel(ChangeOrder $changeOrder): void
    {
        $changeOrder->cancel($this->player(), (int) $this->companyId, (int) $this->orderId);
        Toaster::success(__('dashboard.wholesale.cancelled'));
    }

    public function render()
    {
        $player = $this->player();
        $company = Company::query()->workedAtBy($player)->findOrFail($this->companyId);
        $isManager = $company->roleOf($player) !== 'employee';
        // Employees of the buyer do not see what it buys.
        $order = WholesaleOrder::query()->with(['wholesaler.country', 'receiver.country', 'buyer.owner', 'buyer.employees', 'buyer.holding.employees', 'orderedBy', 'collectedBy', 'plot.region', 'driver', 'items.item'])
            ->where(fn (Builder $query) => $query->handledBy($company)
                ->when($isManager, fn (Builder $query) => $query->orWhere('buyer_company_id', $company->id)))
            ->findOrFail($this->orderId);
        $status = $order->status();
        $isWholesaler = $order->wholesaler_company_id === $company->id;
        $isReceiver = $order->receiver_company_id === $company->id;
        $isGiver = ($order->receiver_company_id ?? $order->wholesaler_company_id) === $company->id;
        $isWaiting = $isGiver && $status === ($isReceiver ? 'arrived' : 'ready');
        $isDriver = $order->driver_player_uuid === $player->uuid;
        $canHandOver = $order->isBrought() ? $isGiver && $isDriver && $status === 'driving' : $isWaiting;

        return $this->view([
            'company' => $company,
            'order' => $order,
            'status' => $status,
            'isWholesaler' => $isWholesaler,
            'isReceiver' => $isReceiver,
            'canCancel' => $isManager && ! $isReceiver && in_array($status, $isWholesaler ? ['placed', 'ready'] : ['placed'], true),
            'canTake' => $isWaiting && $order->isBrought(),
            'canGiveBack' => $isGiver && $status === 'driving' && ($isManager || $isDriver),
            'collectors' => $canHandOver ? ChangeOrder::collectors($order, $order->buyer) : [],
        ])->title(__('dashboard.wholesale.order').' #'.$order->id);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};

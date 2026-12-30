<?php

use App\Actions\Wholesale\ChangeOrder;
use App\Models\Company;
use App\Models\Player;
use App\Models\WholesaleOrder;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

/** Shows an order to the company that buys or to the wholesaler, with what that company can do now. */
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
        $order = WholesaleOrder::query()->with(['wholesaler', 'buyer.owner', 'buyer.employees', 'orderedBy', 'collectedBy', 'items.item'])
            ->where(fn (Builder $query) => $query->where('wholesaler_company_id', $company->id)
                ->when($isManager, fn (Builder $query) => $query->orWhere('buyer_company_id', $company->id)))
            ->findOrFail($this->orderId);
        $isWholesaler = $order->wholesaler_company_id === $company->id;
        $status = $order->status();

        return $this->view([
            'company' => $company,
            'order' => $order,
            'status' => $status,
            'isWholesaler' => $isWholesaler,
            'canCancel' => $isManager && in_array($status, $isWholesaler ? ['placed', 'ready'] : ['placed'], true),
            'collectors' => $isWholesaler && $status === 'ready' ? ChangeOrder::collectors($order->buyer) : [],
        ])->title(__('dashboard.wholesale.order').' #'.$order->id);
    }

    private function player(): Player
    {
        return auth()->user()->accountLink->player;
    }
};

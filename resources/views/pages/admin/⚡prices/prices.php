<?php

use App\Actions\Progression\ChangeResourcePrice;
use App\Enums\DashboardPermission;
use App\Models\Item;
use App\Models\ResourcePrice;
use App\Models\TraderNpc;
use App\Support\Money;
use Livewire\Component;
use Masmerise\Toaster\Toaster;

new class extends Component
{
    public string $item = '';

    public string $price = '';

    public function edit(int $priceId): void
    {
        $price = ResourcePrice::query()->findOrFail($priceId);
        $this->resetErrorBag();
        $this->item = (string) $price->item_id;
        $this->price = Money::fromCents($price->price_cents);
    }

    public function save(ChangeResourcePrice $changeResourcePrice): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $this->price = Money::normalize($this->price);
        $maximum = intdiv(ChangeResourcePrice::MAX_CENTS, 100);
        $this->validate([
            'item' => ['required', 'integer'],
            'price' => ['bail', 'required', 'regex:'.Money::PRICE_PATTERN, 'gt:0', "max:{$maximum}", 'numeric'],
        ], ['price.regex' => __('dashboard.bank.amount_format')], [
            'item' => __('dashboard.progression.item'), 'price' => __('dashboard.progression.prices.price'),
        ]);

        if ($changeResourcePrice->set(auth()->user(), (int) $this->item, Money::toCents($this->price))) {
            Toaster::success(__('dashboard.progression.prices.saved'));
        } else {
            Toaster::info(__('dashboard.lists.nothing_changed'));
        }
        $this->reset();
    }

    public function delete(int $priceId, ChangeResourcePrice $changeResourcePrice): void
    {
        $this->authorize(DashboardPermission::ManageProgression->value);
        $changeResourcePrice->delete(auth()->user(), $priceId);
        Toaster::success(__('dashboard.progression.prices.deleted'));
        $this->reset();
    }

    public function render()
    {
        return $this->view([
            'prices' => ResourcePrice::query()->with('item')->orderBy('price_cents')->orderBy('id')->get(),
            'items' => Item::query()->get()->filter->isSellable()->sortBy(fn (Item $item) => $item->plainName()),
            'traders' => TraderNpc::query()->orderBy('id')->get(),
        ])->title(__('dashboard.progression.prices.title'));
    }
};

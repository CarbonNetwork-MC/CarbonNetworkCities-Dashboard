@php
    // The wholesaler and the receiver both work for the buyer.
    $forBuyer = $isWholesaler || $isReceiver;
@endphp

<div wire:poll.10s class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route($forBuyer ? 'companies.deliveries' : 'companies.orders', $company->id) => __($forBuyer ? 'dashboard.wholesale.deliveries' : 'dashboard.wholesale.purchases'),
    ]" :title="__('dashboard.wholesale.order').' #'.$order->id" />

    @foreach (['order', 'company'] as $field)
        @error($field)
            <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
        @enderror
    @endforeach

    <x-card>
        <x-area :rows="[
            __('dashboard.shop.status') => __('dashboard.wholesale.statuses.'.$status),
            ...($forBuyer ? [
                __('dashboard.wholesale.buyer') => $order->buyer->name,
                __('dashboard.companies.coc_number') => $order->buyer->coc_number,
            ] : []),
            ...($isWholesaler ? [] : [__('dashboard.wholesale.wholesaler') => $order->wholesaler->name.($order->wholesaler->country ? ' ('.$order->wholesaler->country->name.')' : '')]),
            ...($order->receiver && ! $isReceiver ? [__('dashboard.trade.receiver') => $order->receiver->name.($order->receiver->country ? ' ('.$order->receiver->country->name.')' : '')] : []),
            __('dashboard.wholesale.ordered_by') => $order->orderedBy->username ?? '–',
            __('dashboard.wholesale.ordered_on') => $order->created_at?->format('d-m-Y H:i') ?? '–',
            ...($order->arrives_at ? [
                __('dashboard.trade.shipped_on') => $order->shipped_at?->format('d-m-Y H:i') ?? '–',
                __('dashboard.trade.arrives_on') => $order->arrives_at->format('d-m-Y H:i'),
            ] : []),
            ...($order->isBrought() ? [
                __('dashboard.delivery.plot') => $order->plot ? $order->plot->code.' ('.$order->plot->region->display_name.')' : __('dashboard.delivery.plot_gone'),
                ...($order->driver ? [__('dashboard.delivery.driver') => $order->driver->username] : []),
            ] : []),
            ...($order->delivered_at ? [
                __('dashboard.wholesale.collected_by') => $order->collectedBy->username ?? '–',
                __('dashboard.wholesale.delivered_on') => $order->delivered_at->format('d-m-Y H:i'),
            ] : []),
            ...($order->cancelled_at ? [__('dashboard.wholesale.cancelled_on') => $order->cancelled_at->format('d-m-Y H:i')] : []),
        ]" />
        <ul class="mt-6 divide-y divide-gray-200 border-t border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
            @foreach ($order->items as $line)
                <li wire:key="line-{{ $line->id }}" class="flex items-center justify-between gap-4 py-3">
                    <span><span class="font-medium tabular-nums">{{ $line->quantity }} ×</span> {{ $line->item->plainName() }}</span>
                    <x-money :amount="App\Support\Money::fromCents(App\Support\Money::toCents($line->price) * $line->quantity)" />
                </li>
            @endforeach
            @if ($order->receiver && ! $isWholesaler)
                <li class="flex items-center justify-between gap-4 py-3">
                    <span>{{ __('dashboard.trade.fee') }}</span>
                    <x-money :amount="$order->delivery_fee" />
                </li>
            @endif
            @if ($order->isBrought() && ! ($isWholesaler && $order->receiver))
                <li class="flex items-center justify-between gap-4 py-3">
                    <span>{{ __('dashboard.delivery.fee') }}</span>
                    <x-money :amount="$order->shop_delivery_fee" />
                </li>
            @endif
            <li class="flex items-center justify-between gap-4 py-3 text-base font-semibold">
                <span>{{ __('dashboard.shop.total') }}</span>
                <x-money :amount="$isWholesaler ? $order->amountFor($company) : $order->paid()" />
            </li>
        </ul>
        @if ($isReceiver)
            @if (! in_array($status, ['delivered', 'cancelled'], true))
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.held_receiver') }}</p>
            @endif
        @elseif (in_array($status, ['placed', 'ready'], true))
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __(match (true) {
                ! $isWholesaler => 'dashboard.wholesale.held_buyer',
                $order->receiver !== null => 'dashboard.trade.held_wholesaler',
                default => 'dashboard.wholesale.held_wholesaler',
            }) }}</p>
        @elseif (! $isWholesaler && ! $order->isBrought() && in_array($status, ['shipped', 'arrived'], true))
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.collect_help', ['company' => $order->receiver->name]) }}</p>
        @endif
        @if (! $forBuyer && $order->isBrought() && ! in_array($status, ['delivered', 'cancelled'], true))
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.delivery.buyer_help', ['company' => ($order->receiver ?? $order->wholesaler)->name]) }}</p>
        @endif
    </x-card>

    @if ($isWholesaler && $status === 'placed' && $order->receiver)
        <x-card :title="__('dashboard.trade.ship')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.ship_help', ['company' => $order->receiver->name]) }}</p>
            <x-button type="button" wire:click="ship" wire:loading.attr="disabled" wire:target="ship">{{ __('dashboard.trade.ship') }}</x-button>
        </x-card>
    @elseif ($isWholesaler && $status === 'placed')
        <x-card :title="__('dashboard.wholesale.prepare')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.prepare_help') }}</p>
            <x-button type="button" wire:click="markReady" wire:loading.attr="disabled" wire:target="markReady">{{ __('dashboard.wholesale.mark_ready') }}</x-button>
        </x-card>
    @elseif ($canTake)
        <x-card :title="__('dashboard.delivery.take')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.delivery.take_help') }}</p>
            <x-button type="button" wire:click="take" wire:loading.attr="disabled" wire:target="take">{{ __('dashboard.delivery.take') }}</x-button>
        </x-card>
    @elseif ($collectors)
        <x-card :title="__('dashboard.wholesale.handover')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __($order->isBrought() ? 'dashboard.delivery.handover_help' : 'dashboard.wholesale.handover_help', ['company' => $order->buyer->name, 'number' => $order->buyer->coc_number]) }}</p>
            <form wire:submit="deliver" class="space-y-5">
                <x-select name="collector" wire:model="collector" :label="__($order->isBrought() ? 'dashboard.delivery.accepted_by' : 'dashboard.wholesale.collector')" :error="$errors->first('collector')" required>
                    <option value="">{{ __('dashboard.wholesale.choose_collector') }}</option>
                    @foreach ($collectors as $person)
                        <option wire:key="collector-{{ $person->uuid }}" value="{{ $person->uuid }}">{{ $person->username }} ({{ __('dashboard.companies.roles.'.$order->buyer->roleOf($person)) }})</option>
                    @endforeach
                </x-select>
                <x-button wire:loading.attr="disabled" wire:target="deliver">{{ __('dashboard.wholesale.deliver') }}</x-button>
            </form>
        </x-card>
    @endif

    @if ($canGiveBack)
        <x-card :title="__('dashboard.delivery.give_back')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.delivery.give_back_help') }}</p>
            <x-button type="button" wire:click="giveBack" wire:loading.attr="disabled" wire:target="giveBack">{{ __('dashboard.delivery.give_back') }}</x-button>
        </x-card>
    @endif

    @if ($canCancel)
        <x-card :title="__('dashboard.wholesale.cancel')">
            <x-confirm-button
                wire:click="cancel"
                :label="__('dashboard.wholesale.cancel')"
                :help="__($isWholesaler ? 'dashboard.wholesale.cancel_help_wholesaler' : 'dashboard.wholesale.cancel_help_buyer')"
                :confirm="__('dashboard.shop.cancel_sale_confirm')"
            />
        </x-card>
    @endif
</div>

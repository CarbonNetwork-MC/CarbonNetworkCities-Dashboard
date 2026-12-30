<div wire:poll.10s class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route($isWholesaler ? 'companies.deliveries' : 'companies.orders', $company->id) => __($isWholesaler ? 'dashboard.wholesale.deliveries' : 'dashboard.wholesale.purchases'),
    ]" :title="__('dashboard.wholesale.order').' #'.$order->id" />

    @foreach (['order', 'company'] as $field)
        @error($field)
            <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
        @enderror
    @endforeach

    <x-card>
        <x-area :rows="[
            __('dashboard.shop.status') => __('dashboard.wholesale.statuses.'.$status),
            __($isWholesaler ? 'dashboard.wholesale.buyer' : 'dashboard.wholesale.wholesaler') => $isWholesaler ? $order->buyer->name : $order->wholesaler->name,
            ...($isWholesaler ? [__('dashboard.companies.coc_number') => $order->buyer->coc_number] : []),
            __('dashboard.wholesale.ordered_by') => $order->orderedBy->username ?? '–',
            __('dashboard.wholesale.ordered_on') => $order->created_at?->format('d-m-Y H:i') ?? '–',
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
            <li class="flex items-center justify-between gap-4 py-3 text-base font-semibold">
                <span>{{ __('dashboard.shop.total') }}</span>
                <x-money :amount="$order->total" />
            </li>
        </ul>
        @if (in_array($status, ['placed', 'ready'], true))
            <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __($isWholesaler ? 'dashboard.wholesale.held_wholesaler' : 'dashboard.wholesale.held_buyer') }}</p>
        @endif
    </x-card>

    @if ($isWholesaler && $status === 'placed')
        <x-card :title="__('dashboard.wholesale.prepare')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.prepare_help') }}</p>
            <x-button type="button" wire:click="markReady" wire:loading.attr="disabled" wire:target="markReady">{{ __('dashboard.wholesale.mark_ready') }}</x-button>
        </x-card>
    @elseif ($isWholesaler && $status === 'ready')
        <x-card :title="__('dashboard.wholesale.handover')">
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.handover_help', ['company' => $order->buyer->name, 'number' => $order->buyer->coc_number]) }}</p>
            <form wire:submit="deliver" class="space-y-5">
                <x-select name="collector" wire:model="collector" :label="__('dashboard.wholesale.collector')" :error="$errors->first('collector')" required>
                    <option value="">{{ __('dashboard.wholesale.choose_collector') }}</option>
                    @foreach ($collectors as $person)
                        <option wire:key="collector-{{ $person->uuid }}" value="{{ $person->uuid }}">{{ $person->username }} ({{ __('dashboard.companies.roles.'.$order->buyer->roleOf($person)) }})</option>
                    @endforeach
                </x-select>
                <x-button wire:loading.attr="disabled" wire:target="deliver">{{ __('dashboard.wholesale.deliver') }}</x-button>
            </form>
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

<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
    ]" :title="__($deliveries ? 'dashboard.wholesale.deliveries' : 'dashboard.wholesale.purchases')" :help="__($deliveries ? 'dashboard.wholesale.deliveries_help' : 'dashboard.wholesale.purchases_help')">
        @if (! $deliveries)
            <x-slot:actions>
                <a href="{{ route('companies.order-create', $company->id) }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.wholesale.new_order') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        <div class="mb-5 sm:w-1/2 sm:pr-2">
            <x-select name="status" wire:model.live="status" :label="__('dashboard.shop.status')">
                @foreach (['open', 'delivered', 'cancelled', 'all'] as $option)
                    <option value="{{ $option }}">{{ __('dashboard.wholesale.statuses.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($orders->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.no_orders') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($orders as $order)
                    <li wire:key="order-{{ $order->id }}">
                        <a href="{{ route('companies.order', [$company->id, $order->id]) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block font-medium">#{{ $order->id }} · {{ $deliveries ? $order->buyer->name : $order->wholesaler->name }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.wholesale.statuses.'.$order->status()) }} · {{ $order->created_at?->format('d-m-Y H:i') }}</span>
                                @if ($order->receiver_company_id === $company->id)
                                    <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.from', ['company' => $order->wholesaler->name]) }}</span>
                                @endif
                                @if ($order->isBrought() && $order->cancelled_at === null && $order->delivered_at === null)
                                    <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.delivery.bring_to', ['plot' => $order->plot->code ?? '–', 'region' => $order->plot->region->display_name ?? '–']) }}{{ $order->driver ? ' · '.$order->driver->username : '' }}</span>
                                @endif
                            </span>
                            <x-money :amount="$order->amountFor($company)" class="font-medium" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $orders->links() }}</div>
        @endif
    </x-card>
</div>

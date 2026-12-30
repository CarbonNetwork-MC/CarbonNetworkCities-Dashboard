<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
    ]" :title="__('dashboard.shop.sales')">
        <x-slot:actions>
            <a href="{{ route('companies.sell', $company->id) }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.shop.new_sale') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <div class="mb-5 sm:w-1/2 sm:pr-2">
            <x-select name="status" wire:model.live="status" :label="__('dashboard.shop.status')">
                @foreach (['all', 'open', 'paid', 'cancelled'] as $option)
                    <option value="{{ $option }}">{{ __('dashboard.shop.statuses.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($sales->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_sales') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($sales as $sale)
                    <li wire:key="sale-{{ $sale->id }}">
                        <a href="{{ route('companies.sale', [$company->id, $sale->id]) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block font-medium">#{{ $sale->id }} · {{ __('dashboard.shop.statuses.'.$sale->status()) }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $sale->created_at?->format('d-m-Y H:i') }} · {{ $sale->seller->username ?? '–' }}{{ $sale->customer ? ' → '.$sale->customer->username : '' }}</span>
                            </span>
                            <x-money :amount="$sale->total" class="font-medium" />
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $sales->links() }}</div>
        @endif
    </x-card>
</div>

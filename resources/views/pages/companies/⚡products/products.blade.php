<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
    ]" :title="__('dashboard.shop.products')" :help="$isManager ? __('dashboard.shop.own_products_help') : null">
        @if ($isManager && $products->isNotEmpty())
            <x-slot:actions>
                <a href="{{ route('companies.stock', $company->id) }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.shop.update_stock') }}</a>
            </x-slot:actions>
        @endif
    </x-page-header>

    <x-card>
        @if ($products->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_products') }}</p>
        @else
            <table class="w-full text-left text-sm">
                <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">{{ __('dashboard.shop.item') }}</th>
                        <th class="py-2 pr-4 text-right font-medium">{{ __('dashboard.shop.price') }}</th>
                        <th class="py-2 text-right font-medium">{{ __('dashboard.shop.stock') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($products as $product)
                        @php($level = $product->stockLevel())
                        <tr wire:key="product-{{ $product->id }}">
                            <td class="py-3 pr-4">
                                @if ($isManager)
                                    <a href="{{ route('companies.product', [$company->id, $product->id]) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $product->item->plainName() }}</a>
                                @else
                                    <span class="font-medium">{{ $product->item->plainName() }}</span>
                                @endif
                                @if (! $product->canBeSold())
                                    <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.not_sellable') }}</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-right"><x-money :amount="$product->price" /></td>
                            <td class="py-3 text-right">
                                <span class="font-medium tabular-nums">{{ $product->stock }}</span>
                                <x-stock-bar :product="$product" class="mt-1 ml-auto w-20 sm:w-32" />
                                @if ($level !== 'ok')
                                    <span @class(['block', 'text-red-600 dark:text-red-400' => $level === 'critical', 'text-amber-700 dark:text-amber-400' => $level === 'low'])>{{ __($product->stock === 0 ? 'dashboard.shop.levels.empty' : 'dashboard.shop.levels.'.$level) }}</span>
                                @endif
                                @if ($isManager && $product->stock < $product->preferred_stock)
                                    <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.to_order', ['quantity' => $product->preferred_stock - $product->stock]) }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-card>
</div>

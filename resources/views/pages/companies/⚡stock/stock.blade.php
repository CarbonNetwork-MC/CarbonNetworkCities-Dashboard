<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route('companies.products', $company->id) => __('dashboard.shop.products'),
    ]" :title="__('dashboard.shop.update_stock')" :help="__('dashboard.shop.update_stock_help')" />

    <x-card>
        @if ($products->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_products') }}</p>
        @else
            <form wire:submit="save" class="space-y-5">
                <ul class="divide-y divide-gray-200 border-b border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                    @foreach ($products as $product)
                        @php($canAdd = $company->isSourceOf($product->item))
                        <li wire:key="product-{{ $product->id }}" class="py-3 first:pt-0">
                            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                <span class="min-w-0">
                                    <span class="block font-medium">{{ $product->item->plainName() }}</span>
                                    @if (! $canAdd)
                                        <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.only_less') }}</span>
                                    @endif
                                </span>
                                <x-quantity wire:model="counts.{{ $product->id }}" :max="$canAdd ? App\Actions\Shop\Shop::MAX_STOCK : $product->stock" :label="__('dashboard.shop.stock').': '.$product->item->plainName()" />
                            </div>
                            @error('counts.'.$product->id)
                                <p role="alert" class="mt-1.5 text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </li>
                    @endforeach
                </ul>
                @error('company')
                    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
                <x-button wire:loading.attr="disabled" wire:target="save">{{ __('dashboard.lists.save') }}</x-button>
            </form>
        @endif
    </x-card>
</div>

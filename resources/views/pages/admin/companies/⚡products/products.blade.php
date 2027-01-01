@php($muted = 'text-sm text-gray-600 dark:text-gray-400')

<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'admin.index' => __('dashboard.admin'),
        'admin.companies.index' => __('dashboard.companies.title'),
        route('admin.companies.show', $company->id) => $company->name,
    ]" :title="__('dashboard.shop.products')" :help="$company->closed_at ? __('dashboard.companies.is_closed') : __('dashboard.shop.products_help')" />

    @error('company')
        <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
    @enderror

    @if ($canManage && ! $company->closed_at)
        <x-card :title="__('dashboard.shop.add_product')">
            @if ($company->type && ! $company->type->sells_everything)
                <p class="mb-5 {{ $muted }}">{{ __('dashboard.types.sells_only', ['type' => $company->type->name, 'categories' => $company->type->categories->pluck('display_name')->implode(', ') ?: '–']) }}</p>
            @endif
            @if ($company->isWholesaler())
                <p class="mb-5 {{ $muted }}">{{ $company->country ? __('dashboard.trade.wholesaler_help', ['country' => $company->country->name]) : __('dashboard.trade.no_country') }}</p>
            @endif
            <form wire:submit="add" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="itemId" wire:model="itemId" :label="__('dashboard.shop.item')" :error="$errors->first('itemId')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}">{{ $item->plainName() }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="basePrice" wire:model="basePrice" inputmode="decimal" :label="__('dashboard.shop.base_price')" :error="$errors->first('basePrice')" maxlength="11" autocomplete="off" required />
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="isSellable" class="size-4 accent-green-700">
                    {{ __('dashboard.shop.sellable') }}
                </label>
                <x-button>{{ __('dashboard.shop.add_product') }}</x-button>
            </form>

            @if ($groups->isNotEmpty())
                <form wire:submit="addGroup" class="mt-6 space-y-5 border-t border-gray-200 pt-6 dark:border-gray-700">
                    <x-select name="groupId" wire:model="groupId" :label="__('dashboard.shop.group')" :error="$errors->first('groupId')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($groups as $group)
                            <option value="{{ $group->id }}">{{ $group->name }} ({{ trans_choice('dashboard.shop.item_count', $group->items_count) }})</option>
                        @endforeach
                    </x-select>
                    <p class="{{ $muted }}">{{ __('dashboard.shop.add_group_help') }}</p>
                    <x-button>{{ __('dashboard.shop.add_group') }}</x-button>
                </form>
            @endif
        </x-card>
    @endif

    <x-card>
        @if ($products->isEmpty())
            <p class="{{ $muted }}">{{ __('dashboard.shop.no_products') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.shop.item') }}</th>
                            <th class="py-2 pr-4 text-right font-medium">{{ __('dashboard.shop.base_price') }}</th>
                            <th class="py-2 pr-4 text-right font-medium">{{ __('dashboard.shop.price') }}</th>
                            <th class="py-2 text-right font-medium">{{ __('dashboard.shop.stock') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($products as $product)
                            <tr wire:key="product-{{ $product->id }}">
                                <td class="py-3 pr-4">
                                    @if ($canManage)
                                        <a href="{{ route('admin.companies.product', [$company->id, $product->id]) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $product->item->plainName() }}</a>
                                    @else
                                        <span class="font-medium">{{ $product->item->plainName() }}</span>
                                    @endif
                                    @if (! $product->canBeSold())
                                        <span class="block text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.not_sellable') }}</span>
                                    @endif
                                    @if (! $company->fitsType($product->item))
                                        <span class="block text-amber-700 dark:text-amber-400">{{ __('dashboard.types.does_not_fit') }}</span>
                                    @elseif (! $company->mayGet($product->item))
                                        <span class="block text-amber-700 dark:text-amber-400">{{ __('dashboard.trade.does_not_fit', ['countries' => $product->item->countries->pluck('name')->sort()->implode(', ')]) }}</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right"><x-money :amount="$product->base_price" /></td>
                                <td class="py-3 pr-4 text-right"><x-money :amount="$product->price" /></td>
                                <td class="py-3 text-right tabular-nums">{{ $product->stock }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</div>

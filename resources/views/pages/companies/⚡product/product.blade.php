<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route('companies.products', $company->id) => __('dashboard.shop.products'),
    ]" :title="$product->item->plainName()" :help="$product->canBeSold() ? null : __('dashboard.shop.not_sellable')" />

    <x-card :title="__('dashboard.shop.price_and_limits')">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="price" wire:model="price" inputmode="decimal" :label="__('dashboard.shop.price')" :error="$errors->first('price')" maxlength="11" autocomplete="off" required />
                <x-input name="preferred" wire:model="preferred" type="number" min="0" :label="__('dashboard.shop.preferred')" :error="$errors->first('preferred')" required />
                <x-input name="warning" wire:model="warning" type="number" min="0" :label="__('dashboard.shop.warning')" :error="$errors->first('warning')" required />
                <x-input name="critical" wire:model="critical" type="number" min="0" :label="__('dashboard.shop.critical')" :error="$errors->first('critical')" required />
                @if ($company->isWholesaler())
                    <x-input name="maxPerOrder" wire:model="maxPerOrder" type="number" min="1" :label="__('dashboard.wholesale.max_per_order')" :error="$errors->first('maxPerOrder')" :placeholder="__('dashboard.wholesale.no_max')" />
                @endif
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.price_help') }} {{ __('dashboard.shop.advised') }} <x-money :amount="$product->base_price" /></p>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    <x-card :title="__('dashboard.shop.stock').': '.$product->stock">
        @if (! $canAdd)
            <p class="mb-5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.stock_help', ['countries' => $product->item->countries->pluck('name')->sort()->implode(', ')]) }}</p>
        @endif
        <form wire:submit="changeStock" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-3">
                <x-select name="change" wire:model="change" :label="__('dashboard.bank.change')" :error="$errors->first('change')" required>
                    @foreach ($canAdd ? ['add', 'take'] : ['take'] as $option)
                        <option value="{{ $option }}">{{ __('dashboard.shop.stock_changes.'.$option) }}</option>
                    @endforeach
                </x-select>
                <x-input name="quantity" wire:model="quantity" type="number" min="1" :label="__('dashboard.shop.quantity')" :error="$errors->first('quantity')" required />
                <x-input name="note" wire:model="note" :label="__('dashboard.shop.note')" :error="$errors->first('note')" maxlength="100" autocomplete="off" />
            </div>
            <x-button wire:loading.attr="disabled" wire:target="changeStock">{{ __('dashboard.shop.change_stock') }}</x-button>
        </form>

        @if ($history->isNotEmpty())
            <ul class="mt-6 divide-y divide-gray-200 border-t border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                @foreach ($history as $row)
                    <li wire:key="change-{{ $row->id }}" class="flex items-start justify-between gap-4 py-3">
                        <span class="min-w-0">
                            <span class="font-medium">{{ __('dashboard.shop.reasons.'.$row->reason->value) }}</span>
                            @if ($row->company_sale_id)
                                <a href="{{ route('companies.sale', [$company->id, $row->company_sale_id]) }}" class="text-green-700 hover:underline dark:text-green-400">#{{ $row->company_sale_id }}</a>
                            @elseif ($row->wholesale_order_id)
                                <a href="{{ route('companies.order', [$company->id, $row->wholesale_order_id]) }}" class="text-green-700 hover:underline dark:text-green-400">#{{ $row->wholesale_order_id }}</a>
                            @endif
                            <span class="block [overflow-wrap:anywhere] text-gray-600 dark:text-gray-400">{{ collect([$row->created_at?->format('d-m-Y H:i'), $row->player?->username, $row->note])->filter()->implode(' · ') }}</span>
                        </span>
                        <span class="shrink-0 text-right tabular-nums">
                            <span @class(['font-medium', 'text-red-600 dark:text-red-400' => $row->quantity < 0, 'text-green-700 dark:text-green-400' => $row->quantity > 0])>{{ $row->quantity > 0 ? '+' : '' }}{{ $row->quantity }}</span>
                            <span class="block text-gray-600 dark:text-gray-400">{{ $row->stock_after }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $history->links() }}</div>
        @endif
    </x-card>
</div>

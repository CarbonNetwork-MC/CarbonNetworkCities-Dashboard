<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="[
        'dashboard' => __('dashboard.title'),
        'companies.index' => __('dashboard.companies.title'),
        route('companies.show', $company->id) => $company->name,
        route('companies.sales', $company->id) => __('dashboard.shop.sales'),
    ]" :title="__('dashboard.shop.new_sale')" />

    @if (! $hasProducts)
        <x-card>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.nothing_for_sale') }}</p>
        </x-card>
    @else
        <div class="grid items-start gap-4 xl:grid-cols-3">
            <x-card class="min-w-0 xl:col-span-2">
                <form wire:submit="save" class="space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input name="customer" wire:model="customer" :label="__('dashboard.shop.customer_name')" :error="$errors->first('customer')" maxlength="16" autocomplete="off" required />
                        <x-input name="search" type="search" wire:model.live.debounce.300ms="search" :label="__('dashboard.shop.search')" maxlength="50" />
                    </div>

                    <ul class="divide-y divide-gray-200 border-y border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                        @forelse ($products as $product)
                            <li wire:key="product-{{ $product->id }}" class="py-3">
                                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                                    <span class="min-w-0">
                                        <span class="block font-medium">{{ $product->item->plainName() }}</span>
                                        <span class="block text-gray-600 dark:text-gray-400"><x-money :amount="$product->price" /> · {{ __('dashboard.shop.in_stock', ['quantity' => $product->stock]) }}</span>
                                    </span>
                                    <x-quantity
                                        wire:model.live.debounce.300ms="quantities.{{ $product->id }}"
                                        :max="$product->stock"
                                        :disabled="$product->stock === 0"
                                        :label="__('dashboard.shop.quantity').': '.$product->item->plainName()"
                                    />
                                </div>
                                @error('quantities.'.$product->id)
                                    <p class="mt-1.5 text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </li>
                        @empty
                            <li class="py-3 text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_products_found') }}</li>
                        @endforelse
                    </ul>

                    @foreach (['quantities', 'company'] as $field)
                        @error($field)
                            <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    @endforeach

                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <p aria-live="polite">{{ __('dashboard.shop.total') }} <x-money :amount="$total" class="text-2xl font-semibold" /></p>
                        <x-button wire:loading.attr="disabled" wire:target="save">{{ __('dashboard.shop.create_sale') }}</x-button>
                    </div>
                </form>
            </x-card>

            {{-- Only calculates in the browser, so nothing here is sent. --}}
            <x-card :title="__('dashboard.shop.calculator.title')">
                <div
                    wire:ignore
                    x-data="{
                        total: '', stacks: '', items: '',
                        whole(value) { return Math.max(0, Math.trunc(Number(value) || 0)) },
                        split() { this.stacks = Math.floor(this.whole(this.total) / 64); this.items = this.whole(this.total) % 64 },
                        join() { this.total = this.whole(this.stacks) * 64 + this.whole(this.items) },
                    }"
                    class="space-y-4"
                >
                    <p class="-mt-2 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.calculator.help') }}</p>
                    <x-input name="calculator-total" type="number" min="0" x-model="total" @input="split()" :label="__('dashboard.shop.calculator.total')" />
                    <div class="grid grid-cols-2 gap-4">
                        <x-input name="calculator-stacks" type="number" min="0" x-model="stacks" @input="join()" :label="__('dashboard.shop.calculator.stacks')" />
                        <x-input name="calculator-items" type="number" min="0" x-model="items" @input="join()" :label="__('dashboard.shop.calculator.items')" />
                    </div>
                    <button type="button" @click="total = stacks = items = ''" class="cursor-pointer text-sm font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.shop.calculator.reset') }}</button>
                </div>
            </x-card>
        </div>
    @endif
</div>

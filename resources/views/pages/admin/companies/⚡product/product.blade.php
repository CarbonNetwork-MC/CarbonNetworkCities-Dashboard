<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="[
        'admin.index' => __('dashboard.admin'),
        'admin.companies.index' => __('dashboard.companies.title'),
        route('admin.companies.show', $company->id) => $company->name,
        route('admin.companies.products', $company->id) => __('dashboard.shop.products'),
    ]" :title="$product->item->plainName()" />

    @foreach (['company', 'product'] as $field)
        @error($field)
            <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
        @enderror
    @endforeach

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <x-input name="basePrice" wire:model="basePrice" inputmode="decimal" :label="__('dashboard.shop.base_price')" :error="$errors->first('basePrice')" maxlength="11" autocomplete="off" required />
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="isSellable" class="size-4 accent-green-700">
                {{ __('dashboard.shop.sellable') }}
            </label>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.base_price_help') }}</p>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    <x-card :title="__('dashboard.shop.remove_product')">
        <x-confirm-button
            wire:click="remove"
            :label="__('dashboard.shop.remove_product')"
            :help="__('dashboard.shop.remove_product_help')"
            :confirm="__('dashboard.lists.delete_confirm')"
        />
    </x-card>
</div>

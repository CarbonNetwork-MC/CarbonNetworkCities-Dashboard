<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.countries.index' => __('dashboard.lists.countries.title')]" :title="$country->name ?? __('dashboard.lists.countries.create')" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" wire:model="name" :label="__('dashboard.lists.name')" :error="$errors->first('name')" maxlength="100" autocomplete="off" required />
                <x-input name="iso" wire:model="iso" :label="__('dashboard.lists.countries.iso')" :error="$errors->first('iso')" maxlength="2" autocomplete="off" required :disabled="$isStandard" />
                <x-input name="flagCode" wire:model="flagCode" :label="__('dashboard.lists.countries.flag')" :error="$errors->first('flagCode')" maxlength="6" autocomplete="off" placeholder="\ue230" required />
                <x-input name="headId" type="number" wire:model="headId" :label="__('dashboard.lists.countries.head')" :error="$errors->first('headId')" min="1" max="2147483647" />
                <x-input name="deliveryDays" type="number" wire:model="deliveryDays" :label="__('dashboard.trade.delivery_days')" :error="$errors->first('deliveryDays')" min="1" max="30" required />
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.lists.countries.form_help') }}</p>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.trade.delivery_days_help') }}</p>
            @if ($isStandard)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.lists.countries.standard_help') }}</p>
            @endif
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    @if ($country && ! $isStandard)
        <x-card :title="__('dashboard.lists.countries.delete')">
            @if ($isInUse)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.lists.countries.in_use') }}</p>
            @else
                <x-confirm-button
                    wire:click="delete"
                    :label="__('dashboard.lists.countries.delete')"
                    :help="__('dashboard.lists.countries.delete_help')"
                    :confirm="__('dashboard.lists.delete_confirm')"
                />
            @endif
        </x-card>
    @endif
</div>

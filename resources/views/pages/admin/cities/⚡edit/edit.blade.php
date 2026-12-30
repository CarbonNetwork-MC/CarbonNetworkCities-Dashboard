<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.cities.index' => __('dashboard.world.cities.title')]" :title="$city->display_name ?? __('dashboard.world.cities.create')" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="displayName" wire:model="displayName" :label="__('dashboard.world.display_name')" :error="$errors->first('displayName')" maxlength="50" autocomplete="off" required />
                <x-input name="name" wire:model="name" :label="__('dashboard.world.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required :disabled="$city !== null" />
                <x-select name="country" wire:model="country" :label="__('dashboard.world.country')" :error="$errors->first('country')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($countries as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __($city ? 'dashboard.world.name_fixed' : 'dashboard.world.name_help') }}</p>
            <x-button>{{ __('dashboard.world.save') }}</x-button>
        </form>
    </x-card>

    @if ($city)
        <x-card :title="__('dashboard.world.cities.delete')">
            @if ($hasRegions)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.cities.in_use') }}</p>
            @else
                <x-confirm-button
                    wire:click="delete"
                    :label="__('dashboard.world.cities.delete')"
                    :help="__('dashboard.world.delete_help')"
                    :confirm="__('dashboard.world.delete_confirm')"
                />
            @endif
        </x-card>
    @endif
</div>

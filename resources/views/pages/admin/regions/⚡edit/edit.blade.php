<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.regions.index' => __('dashboard.world.regions.title')]" :title="$region->display_name" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="displayName" wire:model="displayName" :label="__('dashboard.world.display_name')" :error="$errors->first('displayName')" maxlength="50" autocomplete="off" required />
                <x-select name="city" wire:model="city" :label="__('dashboard.world.city')" :error="$errors->first('city')" required>
                    @foreach ($cities as $id => $label)
                        <option value="{{ $id }}">{{ $label }}</option>
                    @endforeach
                </x-select>
            </div>
            <x-bounds-fields />
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.regions.bounds_help') }} {{ __('dashboard.world.fixed_name', ['name' => $region->name]) }}</p>
            <x-button>{{ __('dashboard.world.save') }}</x-button>
        </form>
    </x-card>

    <x-card :title="__('dashboard.world.regions.delete')">
        @if ($hasPlots)
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.regions.in_use') }}</p>
        @else
            <x-confirm-button
                wire:click="delete"
                :label="__('dashboard.world.regions.delete')"
                :help="__('dashboard.world.delete_help')"
                :confirm="__('dashboard.world.delete_confirm')"
            />
        @endif
    </x-card>
</div>

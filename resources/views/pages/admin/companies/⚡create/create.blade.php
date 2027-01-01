<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.companies.index' => __('dashboard.companies.title')]" :title="__('dashboard.companies.create')" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" wire:model="name" :label="__('dashboard.companies.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />
                <x-input name="ownerName" wire:model="ownerName" :label="__('dashboard.companies.owner_name')" :error="$errors->first('ownerName')" maxlength="16" autocomplete="off" required />
                <x-select name="type" wire:model="type" :label="__('dashboard.types.type')" :error="$errors->first('type')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($types as $option)
                        <option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</option>
                    @endforeach
                </x-select>
                <x-input name="plot" wire:model="plot" :label="__('dashboard.types.plot_code')" :error="$errors->first('plot')" maxlength="32" autocomplete="off" required />
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.companies.create_help') }}</p>
            <x-button>{{ __('dashboard.companies.create') }}</x-button>
        </form>
    </x-card>
</div>

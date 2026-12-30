<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.colors.index' => __('dashboard.lists.colors.title')]" :title="$color?->label() ?? __('dashboard.lists.colors.create')" :help="$color ? trans_choice('dashboard.lists.player_count', $playerCount) : null" />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" wire:model="name" :label="__('dashboard.lists.name')" :error="$errors->first('name')" maxlength="32" autocomplete="off" required :disabled="$isStandard" />
                <x-input name="hex" type="color" wire:model="hex" :label="__('dashboard.lists.colors.hex')" :error="$errors->first('hex')" class="h-11 cursor-pointer p-1!" required />
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="bold" class="size-4 accent-green-700">
                {{ __('dashboard.lists.colors.bold') }}
            </label>
            @if ($isStandard)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.lists.colors.standard_help') }}</p>
            @endif
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    @if ($color && ! $isStandard)
        <x-card :title="__('dashboard.lists.colors.delete')">
            <x-confirm-button
                wire:click="delete"
                :label="__('dashboard.lists.colors.delete')"
                :help="trans_choice('dashboard.lists.colors.delete_help', $playerCount)"
                :confirm="__('dashboard.lists.delete_confirm')"
            />
        </x-card>
    @endif
</div>

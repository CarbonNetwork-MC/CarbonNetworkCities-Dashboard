<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header
        :pages="['admin.index' => __('dashboard.admin'), 'admin.categories.index' => __('dashboard.items.categories.title')]"
        :title="$title"
        :help="$category ? $category->internal_key.' · '.trans_choice('dashboard.items.categories.item_count', $itemCount) : null"
    />

    <x-card>
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                @if (! $category)
                    <div>
                        <x-input name="key" wire:model="key" :label="__('dashboard.items.categories.key')" :error="$errors->first('key')" maxlength="80" autocomplete="off" spellcheck="false" required />
                        <p class="mt-1.5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.key_help') }}</p>
                    </div>
                @endif
                <x-input name="name" wire:model="name" :label="__('dashboard.lists.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />
                <x-material-input name="material" wire:model="material" :label="__('dashboard.items.categories.icon')" :error="$errors->first('material')" required />
            </div>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    @if ($category)
        <x-card :title="__('dashboard.items.categories.delete')">
            @if ($itemCount > 0)
                <div class="mb-5">
                    <x-select name="target" wire:model="target" :label="__('dashboard.items.categories.target')" :error="$errors->first('target')">
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($others as $option)
                            <option value="{{ $option->id }}">{{ $option->display_name }}</option>
                        @endforeach
                    </x-select>
                </div>
            @endif
            <x-confirm-button
                wire:click="delete"
                :label="__('dashboard.items.categories.delete')"
                :help="trans_choice('dashboard.items.categories.delete_help', $itemCount)"
                :confirm="__('dashboard.lists.delete_confirm')"
            />
        </x-card>
    @endif
</div>

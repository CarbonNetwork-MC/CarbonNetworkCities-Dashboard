<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.mines.index' => __('dashboard.progression.mines.title')]" :title="$mine->name" />

    <x-card :title="__('dashboard.progression.mines.blocks')">
        <form wire:submit="saveBlocks" class="space-y-5">
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.mines.blocks_help') }}</p>
            @foreach ($rows as $index => $row)
                <div wire:key="row-{{ $index }}" class="grid items-start gap-x-5 gap-y-3 sm:grid-cols-[1fr_8rem_auto]">
                    <x-select name="rows.{{ $index }}.block" wire:model="rows.{{ $index }}.block" :label="__('dashboard.progression.block')" :error="$errors->first('rows.'.$index.'.block')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($blocks as $block => $label)
                            <option value="{{ $block }}">{{ $label }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="rows.{{ $index }}.share" wire:model.live.debounce.400ms="rows.{{ $index }}.share" inputmode="decimal" :label="__('dashboard.progression.mines.share')" :error="$errors->first('rows.'.$index.'.share')" maxlength="6" autocomplete="off" required />
                    <button type="button" wire:click="removeRow({{ $index }})" class="cursor-pointer text-red-600 hover:underline dark:text-red-400 justify-self-start text-sm sm:mt-9">{{ __('dashboard.progression.remove') }}</button>
                </div>
            @endforeach
            @foreach (['rows', 'blocks'] as $field)
                @error($field)
                    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            @endforeach
            <button type="button" wire:click="addRow" class="block cursor-pointer text-green-700 hover:underline dark:text-green-400 text-sm font-medium">+ {{ __('dashboard.progression.mines.add_block') }}</button>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.mines.total', ['total' => App\Support\Decimals::format($total)]) }}</p>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    <x-card :title="__('dashboard.progression.mines.borders')">
        <form wire:submit="saveBorders" class="space-y-5">
            <x-bounds-fields />
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.mines.borders_help') }}</p>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    <x-card :title="__('dashboard.progression.mines.delete')">
        <x-confirm-button
            wire:click="delete"
            :label="__('dashboard.progression.mines.delete')"
            :help="__('dashboard.progression.mines.delete_help')"
            :confirm="__('dashboard.lists.delete_confirm')"
        />
    </x-card>
</div>

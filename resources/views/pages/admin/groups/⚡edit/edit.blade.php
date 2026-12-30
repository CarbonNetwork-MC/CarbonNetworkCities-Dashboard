<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.groups.index' => __('dashboard.shop.groups')]" :title="$group->name ?? __('dashboard.shop.new_group')" />

    <x-card>
        <form wire:submit="save" class="space-y-6">
            <x-input name="name" wire:model="name" :label="__('dashboard.lists.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />

            <div class="divide-y divide-gray-200 border-y border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                @foreach ($rows as $index => $row)
                    <div wire:key="row-{{ $index }}" class="space-y-3 py-5">
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-select name="rows.{{ $index }}.item_id" wire:model="rows.{{ $index }}.item_id" :label="__('dashboard.shop.item')" :error="$errors->first('rows.'.$index.'.item_id')" required>
                                <option value="">{{ __('dashboard.world.choose') }}</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}">{{ $item->plainName() }}</option>
                                @endforeach
                            </x-select>
                            <x-input name="rows.{{ $index }}.base_price" wire:model="rows.{{ $index }}.base_price" inputmode="decimal" :label="__('dashboard.shop.base_price')" :error="$errors->first('rows.'.$index.'.base_price')" maxlength="11" autocomplete="off" required />
                        </div>
                        <div class="flex items-center justify-between gap-4 text-sm">
                            <label class="flex items-center gap-2">
                                <input type="checkbox" wire:model="rows.{{ $index }}.is_sellable" class="size-4 accent-green-700">
                                {{ __('dashboard.shop.sellable') }}
                            </label>
                            <button type="button" wire:click="removeRow({{ $index }})" class="cursor-pointer text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.shop.remove_item') }}</button>
                        </div>
                    </div>
                @endforeach
            </div>
            @foreach (['rows', 'items'] as $field)
                @error($field)
                    <p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            @endforeach

            <button type="button" wire:click="addRow" class="block cursor-pointer text-sm font-medium text-green-700 hover:underline dark:text-green-400">+ {{ __('dashboard.shop.add_item') }}</button>
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.group_edit_help') }}</p>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    @if ($group)
        <x-card :title="__('dashboard.shop.delete_group')">
            <x-confirm-button
                wire:click="delete"
                :label="__('dashboard.shop.delete_group')"
                :help="__('dashboard.shop.delete_group_help')"
                :confirm="__('dashboard.lists.delete_confirm')"
            />
        </x-card>
    @endif
</div>

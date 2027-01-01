<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.progression.ores.title')" :help="__('dashboard.progression.ores.help')" />

    <x-card :title="$oreId ? App\Support\Materials::label($block) : __('dashboard.progression.ores.add')">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                @if (! $oreId)
                    <x-material-input name="block" wire:model="block" blocks :label="__('dashboard.progression.block')" :error="$errors->first('block')" required />
                @endif
                <x-select name="item" wire:model="item" :label="__('dashboard.progression.item')" :error="$errors->first('item')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($items as $option)
                        <option value="{{ $option->id }}">{{ $option->plainName() }}</option>
                    @endforeach
                </x-select>
                <x-input name="experience" type="number" min="1" :max="App\Actions\Progression\ChangeOre::MAX_EXPERIENCE" wire:model="experience" label="EXP" :error="$errors->first('experience')" required />
                <x-input name="level" type="number" min="1" wire:model="level" :label="__('dashboard.progression.from_level')" :error="$errors->first('level')" required />
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
                @if ($oreId)
                    <button type="button" wire:click="cancel" class="cursor-pointer text-sm hover:underline">{{ __('dashboard.cancel') }}</button>
                @endif
            </div>
        </form>
    </x-card>

    <x-card>
        @error('ore')
            <p role="alert" class="mb-4 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
        @if ($ores->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.ores.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($ores as $ore)
                    <li wire:key="{{ $ore->id }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ App\Support\Materials::label($ore->block_material) }}</span>
                            <span class="block text-gray-600 dark:text-gray-400">{{ $ore->item->plainName() }} · {{ $ore->experience }} EXP · {{ __('dashboard.player.level', ['level' => $ore->required_level]) }} · {{ trans_choice('dashboard.progression.ores.mine_count', $used->get($ore->block_material, 0)) }}</span>
                        </span>
                        <span class="flex gap-4">
                            <button type="button" wire:click="edit({{ $ore->id }})" class="cursor-pointer text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.progression.change') }}</button>
                            <span x-data="{ confirming: false }" @click.outside="confirming = false">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="cursor-pointer text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.progression.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="delete({{ $ore->id }})" class="cursor-pointer text-red-600 hover:underline dark:text-red-400 font-semibold">{{ __('dashboard.progression.remove_confirm') }}</button>
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

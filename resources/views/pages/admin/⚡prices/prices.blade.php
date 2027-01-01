<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.progression.prices.title')" :help="__('dashboard.progression.prices.help')" />

    <x-card :title="__('dashboard.progression.prices.set')">
        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-select name="item" wire:model="item" :label="__('dashboard.progression.item')" :error="$errors->first('item')" required>
                    <option value="">{{ __('dashboard.world.choose') }}</option>
                    @foreach ($items as $option)
                        <option value="{{ $option->id }}">{{ $option->plainName() }}</option>
                    @endforeach
                </x-select>
                <x-input name="price" wire:model="price" inputmode="decimal" :label="__('dashboard.progression.prices.price')" :error="$errors->first('price')" maxlength="9" autocomplete="off" required />
            </div>
            <x-button>{{ __('dashboard.lists.save') }}</x-button>
        </form>
    </x-card>

    <x-card>
        @if ($prices->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.prices.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($prices as $row)
                    <li wire:key="{{ $row->id }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                        <span class="min-w-0">
                            <span class="font-medium">{{ $row->item->plainName() }}</span>
                            @if (! $row->item->enabled)
                                <span class="text-gray-600 dark:text-gray-400">({{ __('dashboard.items.off') }})</span>
                            @endif
                        </span>
                        <span class="flex items-center gap-4">
                            <x-money :amount="App\Support\Money::fromCents($row->price_cents)" class="font-medium" />
                            <button type="button" wire:click="edit({{ $row->id }})" class="cursor-pointer text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.progression.change') }}</button>
                            <span x-data="{ confirming: false }" @click.outside="confirming = false">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="cursor-pointer text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.progression.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="delete({{ $row->id }})" class="cursor-pointer text-red-600 hover:underline dark:text-red-400 font-semibold">{{ __('dashboard.progression.remove_confirm') }}</button>
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card :title="__('dashboard.progression.prices.traders')">
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.prices.traders_help') }}</p>
        @if ($traders->isNotEmpty())
            <ul class="mt-4 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($traders as $trader)
                    <li wire:key="trader-{{ $trader->id }}" class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3">
                        <span class="min-w-0 font-medium [overflow-wrap:anywhere]">{{ $trader->display_name }}</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ $trader->world }} {{ (int) floor($trader->x) }}, {{ (int) floor($trader->y) }}, {{ (int) floor($trader->z) }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

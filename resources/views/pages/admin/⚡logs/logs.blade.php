<div class="mx-auto max-w-6xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.logs.title')" />

    <div role="group" aria-label="{{ __('dashboard.logs.title') }}" class="flex flex-wrap gap-2 text-sm">
        @foreach ($tabs as $option)
            <button
                type="button"
                wire:click="$set('tab', '{{ $option }}')"
                aria-pressed="{{ $option === $tab ? 'true' : 'false' }}"
                @class([
                    'cursor-pointer rounded-lg px-4 py-2 font-medium',
                    'bg-green-700 text-white' => $option === $tab,
                    'bg-white hover:bg-gray-50 dark:bg-gray-800 dark:hover:bg-gray-700' => $option !== $tab,
                ])
            >{{ __('dashboard.logs.tabs.'.$option) }}</button>
        @endforeach
    </div>

    <x-card>
        <div class="mb-5 grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-input name="actor" type="search" wire:model.live.debounce.400ms="actor" :label="__('dashboard.logs.columns.actor')" maxlength="255" />
            <x-input name="player" type="search" wire:model.live.debounce.400ms="player" :label="__('dashboard.logs.columns.player')" maxlength="16" />
            @if ($tab === 'audit')
                <x-select name="type" wire:model.live="type" :label="__('dashboard.logs.type')">
                    <option value="">{{ __('dashboard.logs.all') }}</option>
                    @foreach ($types as $option)
                        <option value="{{ $option }}">{{ __('dashboard.logs.types.'.$option) }}</option>
                    @endforeach
                </x-select>
                <x-select name="source" wire:model.live="source" :label="__('dashboard.logs.columns.source')">
                    <option value="">{{ __('dashboard.logs.all') }}</option>
                    @foreach ($sources as $option)
                        <option value="{{ $option->value }}">{{ __('dashboard.logs.sources.'.$option->value) }}</option>
                    @endforeach
                </x-select>
            @elseif ($tab === 'companies')
                <x-input name="company" type="search" wire:model.live.debounce.400ms="company" :label="__('dashboard.logs.columns.company')" maxlength="50" />
            @endif
            <x-input name="from" type="date" wire:model.live="from" :label="__('dashboard.logs.from')" />
            <x-input name="until" type="date" wire:model.live="until" :label="__('dashboard.logs.until')" />
            <div>
                <button type="button" wire:click="clearFilters" class="cursor-pointer py-2.5 text-sm text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.logs.clear') }}</button>
            </div>
        </div>

        @if ($rows->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.logs.none') }}</p>
        @else
            {{-- On small screens every row becomes a block with its own labels. --}}
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm max-md:block">
                    <thead class="border-b border-gray-200 text-gray-600 max-md:hidden dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            @foreach (array_keys($rows->first()['cells']) as $column)
                                <th class="py-2 pr-4 font-medium">{{ __('dashboard.logs.columns.'.$column) }}</th>
                            @endforeach
                            @if ($tab === 'audit')
                                <th class="py-2"><span class="sr-only">{{ __('dashboard.logs.details') }}</span></th>
                            @endif
                        </tr>
                    </thead>
                    @foreach ($rows as $row)
                        <tbody wire:key="{{ $tab }}-{{ $row['id'] }}" x-data="{ open: false }" class="border-b border-gray-200 last:border-0 max-md:block max-md:py-3 dark:border-gray-700">
                            <tr class="max-md:block">
                                @foreach ($row['cells'] as $column => $value)
                                    <td @class(['py-3 pr-4 align-top max-md:flex max-md:justify-between max-md:gap-4 max-md:py-1 max-md:pr-0', 'whitespace-nowrap' => $column === 'time', 'max-md:hidden' => blank($value)])>
                                        <span class="text-gray-600 md:hidden dark:text-gray-400">{{ __('dashboard.logs.columns.'.$column) }}</span>
                                        <span @class(['min-w-0 max-md:text-right max-md:[overflow-wrap:anywhere]', '[overflow-wrap:anywhere]' => $column === 'subject'])>{{ $value ?? '–' }}</span>
                                    </td>
                                @endforeach
                                @if ($tab === 'audit')
                                    <td class="py-3 text-right align-top max-md:block max-md:py-1">
                                        @if ($row['before'] || $row['after'])
                                            <button type="button" @click="open = ! open" :aria-expanded="open" class="cursor-pointer text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.logs.details') }}</button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                            @if ($row['before'] || $row['after'])
                                <tr x-show="open" x-cloak class="max-md:block">
                                    <td colspan="7" class="pb-4 max-md:block">
                                        <div class="overflow-x-auto rounded-lg bg-gray-50 p-4 dark:bg-gray-900/50">
                                            <table class="w-full text-left text-xs">
                                                <thead class="text-gray-600 dark:text-gray-400">
                                                    <tr>
                                                        <th class="pr-4 pb-2 font-medium">{{ __('dashboard.logs.field') }}</th>
                                                        <th class="pr-4 pb-2 font-medium">{{ __('dashboard.logs.before') }}</th>
                                                        <th class="pb-2 font-medium">{{ __('dashboard.logs.after') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="font-mono">
                                                    @foreach (array_keys(($row['before'] ?? []) + ($row['after'] ?? [])) as $field)
                                                        <tr>
                                                            <td class="py-1 pr-4 align-top">{{ $field }}</td>
                                                            @foreach (['before', 'after'] as $side)
                                                                @php($value = $row[$side][$field] ?? null)
                                                                <td class="py-1 pr-4 align-top [overflow-wrap:anywhere]">{{ $value === null ? '–' : (is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) }}</td>
                                                            @endforeach
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    @endforeach
                </table>
            </div>
            <div class="mt-4">{{ $page->links() }}</div>
        @endif
    </x-card>
</div>

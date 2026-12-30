<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.world.plots.title')" :help="__('dashboard.world.plots.help')" />

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.world.plots.search')" maxlength="50" />
            <x-select name="region" wire:model.live="region" :label="__('dashboard.world.region')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                @foreach ($regions as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </x-select>
            <x-select name="type" wire:model.live="type" :label="__('dashboard.world.plots.type')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                @foreach ($types as $plotType)
                    <option value="{{ $plotType->value }}">{{ __('dashboard.world.plots.types.'.$plotType->value) }}</option>
                @endforeach
            </x-select>
            <x-select name="owner" wire:model.live="owner" :label="__('dashboard.world.plots.owner')">
                <option value="">{{ __('dashboard.world.all') }}</option>
                @foreach (['player', 'company', 'none'] as $kind)
                    <option value="{{ $kind }}">{{ __('dashboard.world.plots.owners.'.$kind) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($plots->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($plots as $plot)
                    <li wire:key="{{ $plot->id }}">
                        <a href="{{ route('admin.plots.show', $plot->id) }}" class="grid gap-x-4 gap-y-1 sm:grid-cols-3 sm:items-center rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $plot->code }}</span>
                                <span class="block truncate text-gray-600 dark:text-gray-400">{{ $plot->name }}</span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.types.'.$plot->type->value) }} · {{ $plot->region->display_name }}</span>
                            <span class="[overflow-wrap:anywhere] sm:text-right text-gray-600 dark:text-gray-400">
                                {{ $plot->owner->username ?? $plot->ownerCompany->name ?? __('dashboard.world.plots.owners.none') }}@if ($plot->members_count) · {{ trans_choice('dashboard.world.member_count', $plot->members_count) }}@endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $plots->links() }}</div>
        @endif
    </x-card>
</div>

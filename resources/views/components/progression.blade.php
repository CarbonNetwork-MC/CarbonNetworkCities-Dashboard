{{-- Everything a player reached in every profession and what they sold to traders. --}}
@props(['professions', 'income'])

@if ($professions === [])
    <x-card>
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $slot }}</p>
    </x-card>
@endif

@foreach ($professions as $progress)
    <x-card>
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ $progress->profession->label() }}</h2>
            @if ($progress->active)
                <x-badge>{{ __('dashboard.players.active') }}</x-badge>
            @endif
        </div>
        <x-progress-bar :$progress :label="$progress->profession->label()" />
        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.total_experience') }}</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ App\Support\Decimals::format($progress->total) }}</dd>
            </div>
            @if ($progress->upgrades)
                <div>
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.free_points') }}</dt>
                    <dd class="mt-1 font-medium tabular-nums">{{ $progress->points }}</dd>
                </div>
            @endif
            @if ($progress->next)
                <div class="sm:col-span-2">
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.next_reward', ['level' => $progress->next['level']]) }}</dt>
                    <dd class="mt-1 font-medium">{{ implode(', ', $progress->next['rewards']) }}</dd>
                </div>
            @endif
        </dl>

        @if ($progress->upgrades)
            <h3 class="mt-6 mb-1 font-semibold">{{ __('dashboard.progression.rules.upgrades') }}</h3>
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($progress->upgrades as $upgrade)
                    <li class="flex items-center justify-between gap-4 py-3">
                        <span class="min-w-0">
                            <span class="block font-medium">{{ $upgrade['name'] }}</span>
                            <span class="block text-gray-600 dark:text-gray-400">{{ $upgrade['description'] }}@if ($upgrade['rank'] > 0) {{ __('dashboard.progression.now', ['effect' => App\Support\Decimals::format($upgrade['effect'])]) }}@endif</span>
                        </span>
                        <span class="shrink-0 font-medium tabular-nums">{{ $upgrade['rank'] }}/{{ $upgrade['maximum'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
@endforeach

<x-card :title="__('dashboard.progression.sold')">
    @if ($income === [])
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.nothing_sold') }}</p>
    @else
        <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
            @foreach ($income as $row)
                <li class="flex justify-between gap-4 py-3">
                    <span class="min-w-0"><span class="font-medium">{{ $row['name'] }}</span> <span class="text-gray-600 dark:text-gray-400">{{ App\Support\Decimals::format($row['quantity']) }}×</span></span>
                    <x-money :amount="App\Support\Money::fromCents($row['cents'])" />
                </li>
            @endforeach
            <li class="flex justify-between gap-4 py-3 font-semibold">
                <span>{{ __('dashboard.progression.total') }} {{ App\Support\Decimals::format(array_sum(array_column($income, 'quantity'))) }}×</span>
                <x-money :amount="App\Support\Money::fromCents(array_sum(array_column($income, 'cents')))" />
            </li>
        </ul>
    @endif
</x-card>

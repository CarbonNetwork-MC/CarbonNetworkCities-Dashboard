{{-- The level of a player in one profession, with a bar towards the next level. --}}
@props(['progress'])

@php($exp = App\Support\Decimals::format($progress->gained).'/'.App\Support\Decimals::format($progress->cost))
<div {{ $attributes->class('text-sm') }}>
    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
        <span class="font-medium">{{ $progress->profession->label() }} · {{ __('dashboard.player.level', ['level' => $progress->level]) }}</span>
        <span class="tabular-nums text-gray-600 dark:text-gray-400">{{ $exp }} EXP</span>
    </div>
    <div role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress->maximum ? 100 : $progress->percentage() }}" aria-label="{{ $progress->profession->label() }}" class="h-2.5 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
        <div class="h-full rounded-full bg-green-600" style="width: {{ $progress->maximum ? 100 : $progress->percentage() }}%"></div>
    </div>
    <p class="mt-2 text-gray-600 dark:text-gray-400">
        {{ $progress->maximum ? __('dashboard.progression.maximum_level') : __('dashboard.progression.to_level', ['percentage' => App\Support\Decimals::format($progress->percentage()), 'level' => $progress->level + 1]) }}
    </p>
</div>

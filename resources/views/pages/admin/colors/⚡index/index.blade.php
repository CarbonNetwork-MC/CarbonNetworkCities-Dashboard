<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.lists.colors.title')" :help="__('dashboard.lists.colors.help')">
        <x-slot:actions>
            <a href="{{ route('admin.colors.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.lists.colors.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($colors as $color)
                <li wire:key="{{ $color->id }}">
                    <a href="{{ route('admin.colors.edit', $color->id) }}" class="flex items-center gap-3 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="size-5 shrink-0 rounded border border-gray-400" @if ($color->hex) style="background-color: {{ $color->hex }}" @endif aria-hidden="true"></span>
                        <span class="min-w-0 flex-1 truncate font-medium">{{ $color->label() }}@if ($color->is_bold) ({{ __('dashboard.players.bold') }})@endif</span>
                        <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.lists.player_count', $color->players_count) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>

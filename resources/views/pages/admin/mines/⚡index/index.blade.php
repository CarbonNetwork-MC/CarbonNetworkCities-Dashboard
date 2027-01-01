<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.progression.mines.title')" :help="__('dashboard.progression.mines.help')" />

    <x-card>
        @if ($mines->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.progression.mines.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($mines as $mine)
                    <li wire:key="{{ $mine->id }}">
                        <a href="{{ route('admin.mines.edit', $mine->id) }}" class="block rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium">{{ $mine->name }} <span class="font-normal text-gray-600 dark:text-gray-400">{{ $mine->world }}</span></span>
                            <span class="mt-1 block [overflow-wrap:anywhere] text-gray-600 dark:text-gray-400">
                                @foreach ($mine->shares() as $block => $share){{ $loop->first ? '' : ', ' }}{{ App\Support\Decimals::format((float) $share) }}% {{ App\Support\Materials::label($block) }}@endforeach
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

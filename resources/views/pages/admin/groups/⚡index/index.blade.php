<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.shop.groups')" :help="__('dashboard.shop.groups_help')">
        <x-slot:actions>
            <a href="{{ route('admin.groups.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.shop.new_group') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        @if ($groups->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.shop.no_groups') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($groups as $group)
                    <li wire:key="{{ $group->id }}">
                        <a href="{{ route('admin.groups.edit', $group->id) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="min-w-0 truncate font-medium">{{ $group->name }}</span>
                            <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.shop.item_count', $group->items_count) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.items.categories.title')" :help="__('dashboard.items.categories.help')">
        <x-slot:actions>
            <a href="{{ route('admin.categories.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.items.categories.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        @if ($categories->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.items.categories.none') }}</p>
        @endif
        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($categories as $category)
                <li wire:key="{{ $category->id }}">
                    <a href="{{ route('admin.categories.edit', $category->id) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="min-w-0 truncate font-medium">{{ $category->display_name }}</span>
                        <span class="shrink-0 text-gray-600 dark:text-gray-400">{{ trans_choice('dashboard.items.categories.item_count', $category->items_count) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>

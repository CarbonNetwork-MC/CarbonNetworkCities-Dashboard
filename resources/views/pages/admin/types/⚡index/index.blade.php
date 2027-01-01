<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.types.title')" :help="__('dashboard.types.help')">
        <x-slot:actions>
            <a href="{{ route('admin.types.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800">{{ __('dashboard.types.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        @if ($types->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.types.none') }}</p>
        @endif
        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($types as $type)
                <li wire:key="{{ $type->id }}">
                    <a href="{{ route('admin.types.edit', $type->id) }}" class="flex items-center justify-between gap-4 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $type->name }}</span>
                            <span class="block text-gray-600 dark:text-gray-400">{{ $type->code }} · {{ __('dashboard.types.functions.'.$type->function->value) }}</span>
                        </span>
                        <span class="shrink-0 text-right text-gray-600 dark:text-gray-400">
                            {{ trans_choice('dashboard.types.company_count', $type->companies_count) }}
                            <span class="block">{{ __($type->is_requestable ? 'dashboard.types.open' : 'dashboard.types.staff_only') }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>
</div>

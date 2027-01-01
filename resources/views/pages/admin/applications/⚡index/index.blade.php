<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.applications.title')" :help="__('dashboard.applications.help')" />

    <x-card>
        <div class="mb-5 grid gap-4 sm:grid-cols-2">
            <x-select name="status" wire:model.live="status" :label="__('dashboard.companies.status')">
                @foreach ($statuses as $option)
                    <option value="{{ $option }}">{{ __('dashboard.applications.statuses.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($applications->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.applications.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($applications as $application)
                    <li wire:key="{{ $application->id }}">
                        <a href="{{ route('admin.applications.show', $application->id) }}" class="grid gap-x-4 gap-y-1 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 sm:grid-cols-3 sm:items-center dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $application->name }}</span>
                                <span class="block text-gray-600 dark:text-gray-400">{{ $application->type->name }}{{ $application->plot ? ' · '.$application->plot->region->city->country->name : '' }}</span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400">{{ $application->player->username }}</span>
                            <span class="text-gray-600 sm:text-right dark:text-gray-400">{{ __('dashboard.applications.statuses.'.$application->status->value) }} · {{ $application->created_at?->format('d-m-Y') }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $applications->links() }}</div>
        @endif
    </x-card>
</div>

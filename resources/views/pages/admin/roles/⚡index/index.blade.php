<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.roles.title')">
        <x-slot:actions>
            <a href="{{ route('admin.roles.create') }}" class="rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-300">{{ __('dashboard.roles.create') }}</a>
        </x-slot:actions>
    </x-page-header>

    <x-card>
        @if ($roles->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.roles.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($roles as $role)
                    <li>
                        <a href="{{ route('admin.roles.edit', $role->uuid) }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <span class="font-medium [overflow-wrap:anywhere]">{{ $role->name }}</span>
                            <span class="text-gray-600 dark:text-gray-400">
                                {{ $role->name === App\Enums\DashboardRole::Superadmin->value ? __('dashboard.roles.all_permissions') : trans_choice('dashboard.roles.permission_count', $role->permissions_count) }}
                                · {{ trans_choice('dashboard.roles.user_count', $role->users_count) }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
</div>

<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.users.title')" />

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-3">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.users.search')" maxlength="255" />
            <x-select name="role" wire:model.live="role" :label="__('dashboard.users.role')">
                <option value="">{{ __('dashboard.users.all_roles') }}</option>
                @foreach ($roles as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($users->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.users.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                @foreach ($users as $user)
                    <li wire:key="{{ $user->uuid }}">
                        <a href="{{ route('admin.users.show', $user->uuid) }}" class="grid gap-x-4 gap-y-1 rounded-lg px-2 py-3 text-sm hover:bg-gray-50 sm:grid-cols-3 dark:hover:bg-gray-700/50">
                            <span class="min-w-0">
                                <span class="block truncate font-medium">{{ $user->name }}</span>
                                <span class="block truncate text-gray-600 dark:text-gray-400">{{ $user->email }}</span>
                            </span>
                            <span class="self-center text-gray-600 dark:text-gray-400">{{ $user->accountLink?->player->username ?? __('dashboard.users.not_linked') }}</span>
                            <span class="flex flex-wrap items-center gap-1.5 sm:justify-end">
                                @foreach ($user->roles->sortBy('name') as $role)
                                    <x-badge>{{ $role->name }}</x-badge>
                                @endforeach
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $users->links() }}</div>
        @endif
    </x-card>
</div>

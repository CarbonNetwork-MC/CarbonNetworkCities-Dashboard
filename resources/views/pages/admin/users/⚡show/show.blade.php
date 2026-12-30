@php($link = 'cursor-pointer text-red-600 hover:underline dark:text-red-400')

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.users.index' => __('dashboard.users.title')]" :title="$user->name" :help="$canChange ? null : __($isSelf ? 'dashboard.users.is_self' : 'dashboard.users.has_more_rights')" />

    <x-card :title="__('dashboard.users.details')">
        <dl class="grid gap-4 text-sm sm:grid-cols-2">
            @foreach ([
                'email' => $user->email,
                'player' => $player->username ?? __('dashboard.users.not_linked'),
                'language' => __('dashboard.languages.'.$user->locale),
                'registered_on' => $user->created_at?->format('d-m-Y'),
            ] as $label => $value)
                <div>
                    <dt class="text-gray-600 dark:text-gray-400">{{ __('dashboard.users.'.$label) }}</dt>
                    <dd class="mt-1 font-medium [overflow-wrap:anywhere]">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($canManageUser)
            <x-button type="button" wire:click="sendResetLink" wire:loading.attr="disabled" class="mt-5">{{ __('dashboard.users.send_reset_link') }}</x-button>
        @endif
    </x-card>

    <x-card :title="__('dashboard.roles.title')">
        @if ($roles->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.users.no_roles') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($roles as $role)
                    <li wire:key="role-{{ $role['id'] }}" class="flex items-center justify-between gap-4 py-3">
                        <x-badge>{{ $role['name'] }}</x-badge>
                        @if ($role['removable'])
                            <span x-data="{ confirming: false }" class="shrink-0">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.users.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="removeRole('{{ $role['id'] }}')" class="{{ $link }} font-semibold">{{ __('dashboard.users.remove_confirm') }}</button>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($newRoles->isNotEmpty())
            <form wire:submit="addRole" class="mt-5 flex flex-wrap items-end gap-4">
                <div class="min-w-48 flex-1">
                    <x-select name="newRole" wire:model="newRole" :label="__('dashboard.users.new_role')" :error="$errors->first('newRole')" required>
                        <option value="">{{ __('dashboard.users.choose_role') }}</option>
                        @foreach ($newRoles as $option)
                            <option value="{{ $option->uuid }}">{{ $option->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-button>{{ __('dashboard.users.add_role') }}</x-button>
            </form>
        @endif
    </x-card>

    <x-card :title="__('dashboard.users.permissions')">
        @if ($isSuperadmin)
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.roles.superadmin_help') }}</p>
        @elseif ($permissions->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.users.no_permissions') }}</p>
        @else
            <ul class="list-inside list-disc space-y-1 text-sm">
                @foreach ($permissions as $permission)
                    <li>{{ App\Enums\DashboardPermission::label($permission) }}</li>
                @endforeach
            </ul>
        @endif

        @if ($directPermissions->isNotEmpty())
            <h3 class="mt-6 font-semibold">{{ __('dashboard.users.direct_permissions') }}</h3>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.users.direct_permissions_help') }}</p>
            <ul class="mt-2 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($directPermissions as $permission)
                    <li wire:key="permission-{{ $permission['id'] }}" class="flex items-center justify-between gap-4 py-3">
                        {{ App\Enums\DashboardPermission::label($permission['name']) }}
                        @if ($permission['removable'])
                            <span x-data="{ confirming: false }" class="shrink-0">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.users.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="removePermission('{{ $permission['id'] }}')" class="{{ $link }} font-semibold">{{ __('dashboard.users.remove_confirm') }}</button>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    @if ($canManageUser)
        <x-card :title="__('dashboard.users.danger')">
            <div class="space-y-5">
                @if ($player)
                    <x-confirm-button
                        wire:key="unlink"
                        wire:click="unlink"
                        :label="__('dashboard.users.unlink')"
                        :help="__('dashboard.users.unlink_help', ['username' => $player->username])"
                        :confirm="__('dashboard.users.unlink_confirm')"
                    />
                @endif
                <x-confirm-button
                    wire:key="delete"
                    wire:click="delete"
                    :label="__('dashboard.users.delete')"
                    :help="__('dashboard.users.delete_help')"
                    :confirm="__('dashboard.users.delete_confirm')"
                />
            </div>
        </x-card>
    @endif
</div>

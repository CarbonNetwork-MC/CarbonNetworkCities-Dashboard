<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.roles.index' => __('dashboard.roles.title')]" :title="$role->name ?? __('dashboard.roles.create')" :help="$role ? trans_choice('dashboard.roles.user_count', $userCount) : null" />

    <x-card>
        @if ($isSuperadmin)
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.roles.superadmin_help') }}</p>
        @else
            @if (! $canChange)
                <p class="mb-5 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.roles.not_changeable') }}</p>
            @endif
            <form wire:submit="save" class="space-y-5">
                <x-input name="name" wire:model="name" :label="__('dashboard.roles.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required :disabled="! $canChange" />
                <fieldset>
                    <legend class="mb-2 text-sm">{{ __('dashboard.roles.permissions') }}</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($options as $option)
                            <label @class(['flex items-center gap-2 text-sm', 'opacity-60' => ! $option['allowed']])>
                                <input type="checkbox" wire:model="permissions" value="{{ $option['name'] }}" @disabled(! $option['allowed']) class="size-4 accent-green-700">
                                {{ App\Enums\DashboardPermission::label($option['name']) }}
                            </label>
                        @endforeach
                    </div>
                    @if ($canChange && $options->contains('allowed', false))
                        <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.roles.own_permissions_only') }}</p>
                    @endif
                </fieldset>
                @if ($canChange)
                    <x-button>{{ __('dashboard.roles.save') }}</x-button>
                @endif
            </form>
        @endif
    </x-card>

    @if ($role && $canChange)
        <x-card :title="__('dashboard.roles.delete')">
            <x-confirm-button
                wire:click="delete"
                :label="__('dashboard.roles.delete')"
                :help="trans_choice('dashboard.roles.delete_help', $userCount)"
                :confirm="__('dashboard.roles.delete_confirm')"
            />
        </x-card>
    @endif
</div>

@php($link = 'cursor-pointer text-red-600 hover:underline dark:text-red-400')
@php($canViewPlayers = auth()->user()->can(App\Enums\DashboardPermission::ViewPlayers->value))

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.plots.index' => __('dashboard.world.plots.title')]" :title="$plot->code" :help="$canManage ? __('dashboard.world.plots.live_help') : null" />

    <x-card :title="__('dashboard.world.plots.details')">
        @if ($canManage)
            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="name" wire:model="name" :label="__('dashboard.world.plots.name')" :error="$errors->first('name')" maxlength="50" autocomplete="off" required />
                    <x-select name="type" wire:model="type" :label="__('dashboard.world.plots.type')" :error="$errors->first('type')" required>
                        @foreach ($types as $plotType)
                            <option value="{{ $plotType->value }}">{{ __('dashboard.world.plots.types.'.$plotType->value) }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-bounds-fields />
                <fieldset>
                    <legend class="mb-2 text-sm font-medium">{{ __('dashboard.world.plots.teleport') }}</legend>
                    <div class="grid grid-cols-3 gap-3 sm:grid-cols-5">
                        @foreach (['x', 'y', 'z', 'yaw', 'pitch'] as $part)
                            <x-input :name="'teleport.'.$part" type="number" step="any" :wire:model="'teleport.'.$part" :label="__('dashboard.world.plots.teleport_parts.'.$part)" :error="$errors->first('teleport.'.$part)" />
                        @endforeach
                    </div>
                </fieldset>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.details_help') }}</p>
                <x-button>{{ __('dashboard.world.save') }}</x-button>
            </form>
            <hr class="my-6 border-gray-200 dark:border-gray-700">
        @endif
        <x-area :area="$canManage ? null : $plot" :rows="[
            ...($canManage ? [] : [
                __('dashboard.world.plots.name') => $plot->name,
                __('dashboard.world.plots.type') => __('dashboard.world.plots.types.'.$plot->type->value),
                __('dashboard.world.plots.teleport') => $plot->teleport_x === null
                    ? __('dashboard.world.plots.no_teleport')
                    : collect([$plot->teleport_x, $plot->teleport_y, $plot->teleport_z])->map(fn ($value) => round($value, 1))->implode(', '),
            ]),
            __('dashboard.world.region') => $plot->region->display_name,
            __('dashboard.world.city') => $plot->region->city->display_name.', '.$plot->region->city->country->name,
            __('dashboard.world.plots.contents') => trans_choice('dashboard.world.plots.fridge_count', $plot->fridges_count).', '.trans_choice('dashboard.world.plots.item_count', $plot->placed_items_count),
        ]" />
    </x-card>

    <x-card :title="__('dashboard.world.plots.owner')">
        <div class="flex items-center justify-between gap-4 text-sm">
            <span class="min-w-0 font-medium [overflow-wrap:anywhere]">
                @if ($plot->owner && $canViewPlayers)
                    <a href="{{ route('admin.players.show', $plot->owner->uuid) }}" class="text-green-700 hover:underline dark:text-green-400">{{ $plot->owner->username }}</a>
                @else
                    {{ $plot->owner->username ?? $plot->ownerCompany->name ?? __('dashboard.world.plots.owners.none') }}
                @endif
                @if ($plot->ownerCompany)
                    <span class="font-normal text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.owners.company') }}, {{ $plot->ownerCompany->coc_number }}</span>
                @endif
            </span>
            @if ($canManage && ($plot->owner || $plot->ownerCompany))
                <span wire:key="owner-{{ $plot->owner_player_uuid }}-{{ $plot->owner_company_id }}" x-data="{ confirming: false }" class="shrink-0">
                    <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.world.plots.remove') }}</button>
                    <button type="button" x-show="confirming" x-cloak wire:click="removeOwner" class="{{ $link }} font-semibold">{{ __('dashboard.world.plots.remove_confirm') }}</button>
                </span>
            @endif
        </div>

        @if ($canManage)
            <p class="mt-4 text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.owner_help') }}</p>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <form wire:submit="giveToPlayer" class="space-y-4">
                    <x-input name="ownerName" wire:model="ownerName" :label="__('dashboard.world.plots.player')" :error="$errors->first('ownerName')" maxlength="16" autocomplete="off" required />
                    <x-button>{{ __('dashboard.world.plots.give_to_player') }}</x-button>
                </form>
                <form wire:submit="giveToCompany" class="space-y-4">
                    <x-select name="company" wire:model="company" :label="__('dashboard.world.plots.company')" :error="$errors->first('company')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($companies as $openCompany)
                            <option value="{{ $openCompany->id }}">{{ $openCompany->name }} ({{ $openCompany->coc_number }})</option>
                        @endforeach
                    </x-select>
                    <x-button>{{ __('dashboard.world.plots.give_to_company') }}</x-button>
                </form>
            </div>
        @endif
    </x-card>

    <x-card :title="__('dashboard.world.plots.members')">
        @if ($members->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.no_members') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($members as $member)
                    <li wire:key="member-{{ $member->uuid }}" class="flex items-center justify-between gap-4 py-3">
                        @if ($canViewPlayers)
                            <a href="{{ route('admin.players.show', $member->uuid) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $member->username }}</a>
                        @else
                            <span class="font-medium">{{ $member->username }}</span>
                        @endif
                        @if ($canManage)
                            <span x-data="{ confirming: false }" class="shrink-0">
                                <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.world.plots.remove') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="removeMember('{{ $member->uuid }}')" class="{{ $link }} font-semibold">{{ __('dashboard.world.plots.remove_confirm') }}</button>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canManage)
            <form wire:submit="addMember" class="mt-5 space-y-4">
                <x-input name="memberName" wire:model="memberName" :label="__('dashboard.world.plots.player')" :error="$errors->first('memberName')" maxlength="16" autocomplete="off" required />
                <x-button>{{ __('dashboard.world.plots.add_member') }}</x-button>
            </form>
        @endif
    </x-card>

    <x-card :title="__('dashboard.world.plots.locks')">
        @if ($locks->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.no_locks') }}</p>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.locks_help') }}</p>
            <ul class="mt-2 divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($locks as $lock)
                    <li wire:key="lock-{{ $lock->id }}" class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3">
                        <span class="font-medium">{{ $lock->x }}, {{ $lock->y }}, {{ $lock->z }}</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ $lock->members->pluck('username')->implode(', ') ?: __('dashboard.world.plots.owner_only') }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    @if ($canManage)
        <x-card :title="__('dashboard.world.plots.delete')">
            @if ($plot->fridges_count || $plot->placed_items_count)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.world.plots.in_use') }}</p>
            @else
                <x-confirm-button
                    wire:click="delete"
                    :label="__('dashboard.world.plots.delete')"
                    :help="__('dashboard.world.plots.delete_help')"
                    :confirm="__('dashboard.world.delete_confirm')"
                />
            @endif
        </x-card>
    @endif
</div>

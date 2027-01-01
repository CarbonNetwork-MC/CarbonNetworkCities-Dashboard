@php($link = 'cursor-pointer text-red-600 hover:underline dark:text-red-400')
@php($muted = 'text-sm text-gray-600 dark:text-gray-400')
@php($canViewPlayers = auth()->user()->can(App\Enums\DashboardPermission::ViewPlayers->value))
@php($canViewPlots = auth()->user()->can(App\Enums\DashboardPermission::ViewPlots->value))

<div class="mx-auto max-w-3xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin'), 'admin.companies.index' => __('dashboard.companies.title')]" :title="$company->name" :help="$company->closed_at ? __('dashboard.companies.is_closed') : null">
        <x-slot:actions>
            <a href="{{ route('admin.companies.products', $company->id) }}" class="text-sm font-medium text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.shop.products') }}</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Someone else can close the company while this page is open. --}}
    @error('company')
        <x-card><p role="alert" class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p></x-card>
    @enderror

    <x-card :title="__('dashboard.companies.details')">
        <x-area :rows="[
            __('dashboard.companies.coc_number') => $company->coc_number,
            __('dashboard.types.type') => $company->type->name ?? __('dashboard.types.no_type'),
            __('dashboard.world.country') => $company->country->name ?? '–',
            __('dashboard.companies.owner') => $company->owner->username ?? '–',
            ...($company->holding ? [__('dashboard.holding.part_of') => $company->holding->name] : []),
            ...($company->isHolding() ? [__('dashboard.holding.title') => $company->subsidiaries->sortBy('name')->implode('name', ', ') ?: '–'] : []),
            __('dashboard.companies.registered_on') => $company->created_at?->format('d-m-Y') ?? '–',
            ...($company->closed_at ? [__('dashboard.companies.closed_on') => $company->closed_at->format('d-m-Y')] : []),
        ]" />
        @if ($canManage)
            <form wire:submit="setOwner" class="mt-6 space-y-4 border-t border-gray-200 pt-6 dark:border-gray-700">
                <x-input name="ownerName" wire:model="ownerName" :label="__('dashboard.companies.new_owner')" :error="$errors->first('ownerName')" maxlength="16" autocomplete="off" required />
                <p class="{{ $muted }}">{{ __('dashboard.companies.owner_help') }}</p>
                <x-button>{{ __('dashboard.companies.set_owner') }}</x-button>
            </form>
        @endif
    </x-card>

    <x-card :title="__('dashboard.companies.employees')">
        @if ($employees->isEmpty())
            <p class="{{ $muted }}">{{ __('dashboard.companies.no_employees') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($employees as $employee)
                    @php($otherRole = $employee->pivot->role === 'manager' ? 'employee' : 'manager')
                    <li wire:key="employee-{{ $employee->uuid }}-{{ $employee->pivot->role }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                        <span>
                            @if ($canViewPlayers)
                                <a href="{{ route('admin.players.show', $employee->uuid) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $employee->username }}</a>
                            @else
                                <span class="font-medium">{{ $employee->username }}</span>
                            @endif
                            <span class="text-gray-600 dark:text-gray-400">· {{ __('dashboard.companies.roles.'.$employee->pivot->role) }}</span>
                        </span>
                        @if ($canChangeEmployees)
                            <span x-data="{ confirming: false }" class="flex shrink-0 gap-4">
                                <button type="button" wire:click="setRole('{{ $employee->uuid }}', '{{ $otherRole }}')" class="cursor-pointer text-green-700 hover:underline dark:text-green-400">{{ __('dashboard.companies.make.'.$otherRole) }}</button>
                                <button type="button" x-show="! confirming" @click="confirming = true" class="{{ $link }}">{{ __('dashboard.companies.fire') }}</button>
                                <button type="button" x-show="confirming" x-cloak wire:click="fire('{{ $employee->uuid }}')" class="{{ $link }} font-semibold">{{ __('dashboard.companies.fire_confirm') }}</button>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canChangeEmployees)
            <form wire:submit="hire" class="mt-5 space-y-4">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="employeeName" wire:model="employeeName" :label="__('dashboard.companies.employee_name')" :error="$errors->first('employeeName')" maxlength="16" autocomplete="off" required />
                    <x-select name="role" wire:model="role" :label="__('dashboard.companies.role')" :error="$errors->first('role')" required>
                        @foreach ($roles as $option)
                            <option value="{{ $option->value }}">{{ __('dashboard.companies.roles.'.$option->value) }}</option>
                        @endforeach
                    </x-select>
                </div>
                <x-button>{{ __('dashboard.companies.hire') }}</x-button>
            </form>
        @endif
    </x-card>

    @if ($canManage)
        <x-card :title="__('dashboard.types.type_and_country')">
            <form wire:submit="setType" class="space-y-4">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="type" wire:model="type" :label="__('dashboard.types.type')" :error="$errors->first('type')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($types as $option)
                            <option value="{{ $option->id }}">{{ $option->name }} ({{ $option->code }})</option>
                        @endforeach
                    </x-select>
                    <x-select name="country" wire:model="country" :label="__('dashboard.world.country')" :error="$errors->first('country')" required>
                        <option value="">{{ __('dashboard.world.choose') }}</option>
                        @foreach ($countries as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </x-select>
                </div>
                <p class="{{ $muted }}">{{ __('dashboard.types.set_help') }}</p>
                <x-button>{{ __('dashboard.lists.save') }}</x-button>
            </form>
        </x-card>
    @endif

    @if ($canSendMessage)
        <x-card :title="__('dashboard.notifications.send')">
            <form wire:submit="sendMessage" class="space-y-4">
                <div>
                    <label for="message" class="mb-2 block text-sm">{{ __('dashboard.notifications.message') }}</label>
                    <textarea id="message" wire:model="message" rows="3" maxlength="500" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror class="block w-full rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm text-gray-900 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600"></textarea>
                    @error('message')
                        <p id="message-error" class="mt-1.5 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
                <p class="{{ $muted }}">{{ __('dashboard.notifications.send_help') }}</p>
                <x-button wire:loading.attr="disabled" wire:target="sendMessage">{{ __('dashboard.notifications.send') }}</x-button>
            </form>
        </x-card>
    @endif

    @if ($canViewAccounts)
        <x-card :title="__('dashboard.companies.accounts')">
            <x-bank-accounts :accounts="$accounts" :href="fn ($account) => route('admin.accounts.show', ['company', $account->id])" />
        </x-card>
    @endif

    <x-card :title="__('dashboard.world.plots.title')">
        @if ($plots->isEmpty())
            <p class="{{ $muted }}">{{ __('dashboard.companies.no_plots') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($plots as $plot)
                    <li wire:key="plot-{{ $plot->id }}" class="flex items-center justify-between gap-4 py-3">
                        @if ($canViewPlots)
                            <a href="{{ route('admin.plots.show', $plot->id) }}" class="font-medium text-green-700 hover:underline dark:text-green-400">{{ $plot->code }}</a>
                        @else
                            <span class="font-medium">{{ $plot->code }}</span>
                        @endif
                        <span class="min-w-0 truncate text-gray-600 dark:text-gray-400">{{ $plot->name }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <x-card :title="__('dashboard.companies.history')">
        <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
            @foreach ($history as $row)
                <li wire:key="history-{{ $row->id }}" class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-3">
                    <span>
                        <span class="font-medium">{{ __('dashboard.logs.company_actions.'.$row->action->value) }}</span>
                        <span class="text-gray-600 dark:text-gray-400">{{ collect([$row->player?->username, $row->role ? __('dashboard.companies.roles.'.$row->role->value) : null])->filter()->implode(' · ') }}</span>
                    </span>
                    <span class="text-gray-600 dark:text-gray-400">{{ $row->actor->username ?? __('dashboard.logs.unknown_actor') }}, {{ $row->created_at?->format('d-m-Y H:i') }}</span>
                </li>
            @endforeach
        </ul>
    </x-card>

    @if ($canManage)
        <x-card :title="__('dashboard.companies.close')">
            @if ($plots->isNotEmpty())
                <p class="{{ $muted }}">{{ __('dashboard.companies.has_plots') }}</p>
            @else
                <x-confirm-button
                    wire:click="close"
                    :label="__('dashboard.companies.close')"
                    :help="__('dashboard.companies.close_help')"
                    :confirm="__('dashboard.companies.close_confirm')"
                />
            @endif
        </x-card>
    @endif
</div>

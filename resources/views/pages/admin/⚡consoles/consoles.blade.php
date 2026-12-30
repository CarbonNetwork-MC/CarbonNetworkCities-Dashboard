<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.bank.consoles.title')" :help="__('dashboard.bank.consoles.help')" />

    <x-card>
        <div class="mb-5 sm:w-1/2 sm:pr-2">
            <x-input name="search" type="search" wire:model.live.debounce.400ms="search" :label="__('dashboard.bank.consoles.search')" maxlength="50" />
        </div>

        @if ($consoles->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.consoles.none') }}</p>
        @else
            <ul class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                @foreach ($consoles as $console)
                    <li wire:key="{{ $console->id }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3">
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $console->company->name }}</span>
                            <span class="block [overflow-wrap:anywhere] text-gray-600 dark:text-gray-400">{{ $console->plot->code }} · {{ $console->world }} {{ $console->x }}, {{ $console->y }}, {{ $console->z }} · {{ $console->companyBankAccount->name }}</span>
                        </span>
                        <span class="flex flex-wrap items-center gap-x-4 gap-y-1">
                            <span class="text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.consoles.states.'.$console->state()) }}</span>
                            <button type="button" wire:click="setActive({{ $console->id }}, {{ $console->is_active ? 'false' : 'true' }})" @class([
                                'cursor-pointer hover:underline',
                                'text-red-600 dark:text-red-400' => $console->is_active,
                                'text-green-700 dark:text-green-400' => ! $console->is_active,
                            ])>{{ __('dashboard.bank.consoles.'.($console->is_active ? 'turn_off' : 'turn_on')) }}</button>
                        </span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4">{{ $consoles->links() }}</div>
        @endif
    </x-card>
</div>

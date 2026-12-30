<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <h1 class="text-xl font-semibold">{{ __('dashboard.accounts.title') }}</h1>
    <x-card :class="$accounts->isEmpty() ? '' : 'overflow-hidden p-0!'">
        <x-bank-accounts :accounts="$accounts" list />
    </x-card>
</div>

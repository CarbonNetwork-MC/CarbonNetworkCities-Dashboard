<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['dashboard' => __('dashboard.title')]" :title="__('dashboard.accounts.menu')" />
    <x-card :class="$accounts->isEmpty() ? '' : 'overflow-hidden p-0!'">
        <x-bank-accounts :accounts="$accounts" list />
    </x-card>
</div>

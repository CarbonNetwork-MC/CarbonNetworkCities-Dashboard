<div wire:poll.10s class="mx-auto max-w-5xl space-y-4">
    <x-card>
        <x-breadcrumbs :pages="[
            'dashboard' => __('dashboard.title'),
            'companies.index' => __('dashboard.companies.title'),
            route('companies.show', $company->id) => $company->name,
        ]" :current="$account->name" class="mb-3" />
        <h1 class="text-xl font-semibold break-words">{{ $account->name }} <span class="font-normal text-gray-600 dark:text-gray-400">#{{ $account->id }}</span></h1>
        <x-money :amount="$account->balance" class="mt-2 block text-3xl font-semibold" />
    </x-card>

    <x-card :title="__('dashboard.accounts.transactions')">
        <x-transactions :transactions="$transactions" :direction="$direction" />
    </x-card>
</div>

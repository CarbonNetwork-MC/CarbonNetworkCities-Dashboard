@php($owner = $company ? $company->name : $player->username)
@php($ownerUrl = match (true) {
    $company && auth()->user()->can(App\Enums\DashboardPermission::ViewCompanies->value) => route('admin.companies.show', $company->id),
    $player && auth()->user()->can(App\Enums\DashboardPermission::ViewPlayers->value) => route('admin.players.show', $player->uuid),
    default => null,
})

<div class="mx-auto max-w-5xl space-y-4">
    <x-card>
        <x-breadcrumbs :pages="['admin.index' => __('dashboard.admin'), 'admin.accounts.index' => __('dashboard.accounts.title')]" :current="'#'.$account->id" class="mb-3" />
        <h1 class="text-xl font-semibold break-words">{{ $account->displayName() }} <span class="font-normal text-gray-600 dark:text-gray-400">#{{ $account->id }}</span></h1>
        <p class="text-sm text-gray-600 dark:text-gray-400">
            {{ __('dashboard.bank.kinds.'.$kind) }} ·
            @if ($ownerUrl)
                <a href="{{ $ownerUrl }}" class="text-green-700 hover:underline dark:text-green-400">{{ $owner }}</a>
            @else
                {{ $owner }}
            @endif
        </p>
        <x-money :amount="$account->balance" class="mt-2 block text-3xl font-semibold" />
    </x-card>

    @if ($canCorrect)
        <x-card :title="__('dashboard.bank.correct')">
            <form wire:submit="correct" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-select name="change" wire:model="change" :label="__('dashboard.bank.change')" :error="$errors->first('change')" required>
                        @foreach (['add', 'take'] as $option)
                            <option value="{{ $option }}">{{ __('dashboard.bank.changes.'.$option) }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="amount" wire:model="amount" inputmode="decimal" :label="__('dashboard.bank.amount')" :error="$errors->first('amount') ?: $errors->first('company')" maxlength="13" autocomplete="off" required />
                </div>
                <x-input name="reason" wire:model="reason" :label="__('dashboard.bank.reason')" :error="$errors->first('reason')" maxlength="150" autocomplete="off" required />
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.bank.correct_help') }}</p>
                <x-button wire:loading.attr="disabled" wire:target="correct">{{ __('dashboard.bank.correct') }}</x-button>
            </form>
        </x-card>
    @endif

    <x-card :title="__('dashboard.accounts.transactions')">
        <x-transactions :transactions="$transactions" :direction="$direction" />
    </x-card>
</div>

<div class="mx-auto max-w-5xl space-y-4">
    <x-page-header :pages="['admin.index' => __('dashboard.admin')]" :title="__('dashboard.grants.title')" />

    @can(App\Enums\DashboardPermission::ManageGrants->value)
        <x-card :title="__('dashboard.grants.add')">
            <form wire:submit="add" class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-input name="username" wire:model="username" :label="__('dashboard.grants.player')" :error="$errors->first('username')" autocomplete="off" maxlength="16" required />
                    <x-select name="item_id" wire:model="item_id" :label="__('dashboard.grants.item')" :error="$errors->first('item_id')" required>
                        <option value="">{{ __('dashboard.grants.choose_item') }}</option>
                        @foreach ($items as $item)
                            <option value="{{ $item->id }}">{{ $item->plainName() }}</option>
                        @endforeach
                    </x-select>
                    <x-input name="quantity" wire:model="quantity" type="number" :label="__('dashboard.grants.quantity')" :error="$errors->first('quantity')" min="1" :max="App\Actions\Grants\AddGrant::MAX_QUANTITY" required />
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.grants.help') }}</p>
                <x-button>{{ __('dashboard.grants.submit') }}</x-button>
            </form>
        </x-card>
    @endcan

    <x-card>
        <div class="mb-5 grid items-end gap-4 sm:grid-cols-3">
            <x-input name="player" type="search" wire:model.live.debounce.400ms="player" :label="__('dashboard.grants.search')" maxlength="16" />
            <x-select name="status" wire:model.live="status" :label="__('dashboard.grants.status')">
                @foreach ($statuses as $option)
                    <option value="{{ $option }}">{{ __('dashboard.grants.statuses.'.$option) }}</option>
                @endforeach
            </x-select>
        </div>

        @if ($grants->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.grants.none') }}</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-400">
                        <tr>
                            <th class="py-2 pr-4 font-medium">#</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.grants.player') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.grants.item') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.grants.quantity') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.grants.added_on') }}</th>
                            <th class="py-2 pr-4 font-medium">{{ __('dashboard.grants.status') }}</th>
                            <th class="py-2"><span class="sr-only">{{ __('dashboard.grants.remove') }}</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @foreach ($grants as $grant)
                            <tr wire:key="grant-{{ $grant->id }}">
                                <td class="py-3 pr-4">{{ $grant->id }}</td>
                                <td class="py-3 pr-4">{{ $grant->player->username }}</td>
                                <td class="py-3 pr-4">{{ $grant->item?->plainName() }}</td>
                                <td class="py-3 pr-4">{{ $grant->quantity }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">{{ $grant->created_at?->format('d-m-Y') }}</td>
                                <td class="py-3 pr-4">{{ __('dashboard.grants.statuses.'.($grant->claimed_at ? 'claimed' : 'unclaimed')) }}</td>
                                <td class="py-3 text-right">
                                    @if (! $grant->claimed_at && auth()->user()->can(App\Enums\DashboardPermission::ManageGrants->value))
                                        <span x-data="{ confirming: false }">
                                            <button type="button" x-show="! confirming" @click="confirming = true" class="cursor-pointer text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.grants.remove') }}</button>
                                            <button type="button" x-show="confirming" x-cloak wire:click="remove({{ $grant->id }})" class="cursor-pointer font-semibold text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.grants.remove_confirm') }}</button>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $grants->links() }}</div>
        @endif
    </x-card>
</div>

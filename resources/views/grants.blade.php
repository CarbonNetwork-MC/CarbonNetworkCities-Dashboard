<x-layouts::app :title="__('dashboard.grants.title')">
    <div class="mx-auto max-w-5xl space-y-4">
        <h1 class="text-xl font-semibold">{{ __('dashboard.grants.title') }}</h1>

        @can(App\Enums\DashboardPermission::ManageGrants->value)
            <x-card :title="__('dashboard.grants.add')">
                <form method="POST" action="{{ route('grants.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="request_id" value="{{ Str::uuid() }}">
                    <div class="grid gap-5 sm:grid-cols-3">
                        <x-input name="username" :label="__('dashboard.grants.player')" :value="old('username')" :error="$errors->first('username')" autocomplete="off" maxlength="16" required />
                        <x-select name="item_id" :label="__('dashboard.grants.item')" :error="$errors->first('item_id')" required>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}" @selected((string) $item->id === old('item_id'))>{{ $item->plainName() }}</option>
                            @endforeach
                        </x-select>
                        <x-input name="quantity" type="number" :label="__('dashboard.grants.quantity')" :value="old('quantity', 1)" :error="$errors->first('quantity')" min="1" :max="App\Actions\Grants\AddGrant::MAX_QUANTITY" required />
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.grants.help') }}</p>
                    <x-button>{{ __('dashboard.grants.submit') }}</x-button>
                </form>
            </x-card>
        @endcan

        <x-card>
            <form method="GET" action="{{ route('grants.index') }}" class="mb-5 grid items-end gap-4 sm:grid-cols-3">
                <x-input name="player" type="search" :label="__('dashboard.grants.search')" :value="$player" maxlength="16" />
                <x-select name="status" :label="__('dashboard.grants.status')">
                    @foreach ($statuses as $option)
                        <option value="{{ $option }}" @selected($option === $status)>{{ __('dashboard.grants.statuses.'.$option) }}</option>
                    @endforeach
                </x-select>
                <div><x-button>{{ __('dashboard.grants.filter') }}</x-button></div>
            </form>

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
                                <tr>
                                    <td class="py-3 pr-4">{{ $grant->id }}</td>
                                    <td class="py-3 pr-4">{{ $grant->player->username }}</td>
                                    <td class="py-3 pr-4">{{ $grant->item?->plainName() }}</td>
                                    <td class="py-3 pr-4">{{ $grant->quantity }}</td>
                                    <td class="py-3 pr-4 whitespace-nowrap">{{ $grant->created_at?->format('d-m-Y') }}</td>
                                    <td class="py-3 pr-4">{{ __('dashboard.grants.statuses.'.($grant->claimed_at ? 'claimed' : 'unclaimed')) }}</td>
                                    <td class="py-3 text-right">
                                        @if (! $grant->claimed_at && auth()->user()->can(App\Enums\DashboardPermission::ManageGrants->value))
                                            <form method="POST" action="{{ route('grants.destroy', $grant->id) }}" x-data="{ confirming: false }">
                                                @csrf
                                                @method('DELETE')
                                                <button type="button" x-show="! confirming" @click="confirming = true" class="cursor-pointer text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.grants.remove') }}</button>
                                                <button x-show="confirming" x-cloak class="cursor-pointer font-semibold text-red-600 hover:underline dark:text-red-400">{{ __('dashboard.grants.remove_confirm') }}</button>
                                            </form>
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
</x-layouts::app>

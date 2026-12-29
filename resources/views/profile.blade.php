<x-layouts::app :title="__('dashboard.profile.title')">
    <div class="mx-auto max-w-3xl space-y-4">
        <h1 class="text-xl font-semibold">{{ __('dashboard.profile.title') }}</h1>

        <x-card :title="__('dashboard.profile.details')">
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-input name="name" :label="__('dashboard.auth.name')" :value="old('name', $user->name)" :error="$errors->first('name')" autocomplete="name" maxlength="255" required />
                <x-input name="email" type="email" :label="__('dashboard.auth.email')" :value="old('email', $user->email)" :error="$errors->first('email')" autocomplete="email" maxlength="255" required />
                <x-input name="email_password" type="password" :label="__('dashboard.profile.email_password')" :error="$errors->first('email_password')" autocomplete="current-password" />
                <div>
                    <label for="locale" class="mb-2 block text-sm font-medium">{{ __('dashboard.language') }}</label>
                    <select id="locale" name="locale" class="block w-full rounded-lg border border-gray-300 bg-gray-100 p-2.5 text-sm text-gray-900 focus:border-green-600 focus:ring-2 focus:ring-green-600 focus:outline-none">
                        @foreach (config('app.available_locales') as $locale)
                            <option value="{{ $locale }}" @selected($locale === old('locale', $user->locale))>{{ __('dashboard.languages.'.$locale) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-button>{{ __('dashboard.profile.save') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('dashboard.profile.password')">
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-5">
                @csrf
                @method('PUT')
                <x-input name="current_password" type="password" :label="__('dashboard.profile.current_password')" :error="$errors->first('current_password')" autocomplete="current-password" required />
                <x-input name="password" type="password" :label="__('dashboard.auth.new_password')" :error="$errors->first('password')" autocomplete="new-password" required />
                <x-input name="password_confirmation" type="password" :label="__('dashboard.auth.confirm_password')" autocomplete="new-password" required />
                <x-button>{{ __('dashboard.profile.save') }}</x-button>
            </form>
        </x-card>

        <x-card :title="__('dashboard.player.title')">
            @if ($player)
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.player.linked', ['username' => $player->username]) }}</p>
                <div x-data="{ confirming: false }" class="mt-5">
                    <x-button type="button" danger x-show="! confirming" @click="confirming = true">{{ __('dashboard.link.unlink') }}</x-button>
                    <form x-show="confirming" x-cloak method="POST" action="{{ route('link.destroy') }}" class="space-y-5">
                        @csrf
                        @method('DELETE')
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('dashboard.link.unlink_help') }}</p>
                        <x-button danger>{{ __('dashboard.link.unlink_confirm') }}</x-button>
                    </form>
                </div>
            @else
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('dashboard.player.not_linked') }}
                    <a href="{{ route('link.create') }}" class="text-green-700 hover:underline dark:text-green-500">{{ __('dashboard.link.title') }}</a>
                </p>
            @endif
        </x-card>
    </div>
</x-layouts::app>

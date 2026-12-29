<x-layouts::guest :title="__('dashboard.auth.login')">
    <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
        @csrf
        <x-input name="email" type="email" :label="__('dashboard.auth.email')" :value="old('email')" :error="$errors->first('email')" autocomplete="username" required autofocus />
        <x-input name="password" type="password" :label="__('dashboard.auth.password')" :error="$errors->first('password')" autocomplete="current-password" required />

        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
            <label class="flex items-center gap-2">
                <input type="checkbox" name="remember" value="1" class="size-4 accent-green-700">
                {{ __('dashboard.auth.remember') }}
            </label>
            <a href="{{ route('password.request') }}" class="text-green-500 hover:underline">{{ __('dashboard.auth.forgot_password') }}</a>
        </div>

        <x-button class="w-full">{{ __('dashboard.auth.login') }}</x-button>
    </form>

    @if (config('auth.registration_enabled'))
        <p class="text-sm">
            {{ __('dashboard.auth.no_account') }}
            <a href="{{ route('register') }}" class="text-green-500 hover:underline">{{ __('dashboard.auth.register') }}</a>
        </p>
    @endif
</x-layouts::guest>

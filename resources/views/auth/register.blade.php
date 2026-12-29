<x-layouts::guest :title="__('dashboard.auth.register')">
    <form method="POST" action="{{ route('register.store') }}" class="space-y-5">
        @csrf
        <x-input name="name" :label="__('dashboard.auth.name')" :value="old('name')" :error="$errors->first('name')" autocomplete="name" maxlength="255" required autofocus />
        <x-input name="email" type="email" :label="__('dashboard.auth.email')" :value="old('email')" :error="$errors->first('email')" autocomplete="username" maxlength="255" required />
        <x-input name="password" type="password" :label="__('dashboard.auth.password')" :error="$errors->first('password')" autocomplete="new-password" required />
        <x-input name="password_confirmation" type="password" :label="__('dashboard.auth.confirm_password')" autocomplete="new-password" required />

        <x-button class="w-full">{{ __('dashboard.auth.register') }}</x-button>
    </form>

    <p class="text-sm">
        {{ __('dashboard.auth.has_account') }}
        <a href="{{ route('login') }}" class="text-green-500 hover:underline">{{ __('dashboard.auth.login') }}</a>
    </p>
</x-layouts::guest>

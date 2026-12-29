<x-layouts::guest :title="__('dashboard.auth.forgot_password')">
    <p class="text-sm">{{ __('dashboard.auth.forgot_password_help') }}</p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-input name="email" type="email" :label="__('dashboard.auth.email')" :value="old('email')" :error="$errors->first('email')" autocomplete="username" required autofocus />

        <x-button class="w-full">{{ __('dashboard.auth.send_reset_link') }}</x-button>
    </form>

    <a href="{{ route('login') }}" class="inline-block text-sm text-green-500 hover:underline">{{ __('dashboard.auth.back_to_login') }}</a>
</x-layouts::guest>

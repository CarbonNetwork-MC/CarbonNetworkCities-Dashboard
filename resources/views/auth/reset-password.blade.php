<x-layouts::guest :title="__('dashboard.auth.reset_password')">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-input name="email" type="email" :label="__('dashboard.auth.email')" :value="old('email', $email)" :error="$errors->first('email')" autocomplete="username" required />
        <x-input name="password" type="password" :label="__('dashboard.auth.new_password')" :error="$errors->first('password')" autocomplete="new-password" required autofocus />
        <x-input name="password_confirmation" type="password" :label="__('dashboard.auth.confirm_password')" autocomplete="new-password" required />

        <x-button class="w-full">{{ __('dashboard.auth.reset_password') }}</x-button>
    </form>
</x-layouts::guest>

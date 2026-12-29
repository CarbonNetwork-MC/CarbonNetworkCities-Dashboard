<x-layouts::app :title="__('dashboard.link.title')">
    <x-card :title="__('dashboard.link.title')" class="mx-auto max-w-xl">
        <ol class="mb-6 list-inside list-decimal space-y-2 text-sm text-gray-600 dark:text-gray-400">
            <li>{{ __('dashboard.link.step_join') }}</li>
            <li>{{ __('dashboard.link.step_command') }} <code class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-gray-900 dark:bg-gray-900 dark:text-gray-100">/account link</code></li>
            <li>{{ __('dashboard.link.step_code') }}</li>
        </ol>

        <form method="POST" action="{{ route('link.store') }}" class="space-y-5">
            @csrf
            <x-input name="code" :label="__('dashboard.link.code')" :error="$errors->first('code')" placeholder="XXXX-XXXX-XXXX" maxlength="32" autocomplete="off" autocapitalize="characters" spellcheck="false" required autofocus />
            <x-button>{{ __('dashboard.link.submit') }}</x-button>
        </form>
    </x-card>
</x-layouts::app>

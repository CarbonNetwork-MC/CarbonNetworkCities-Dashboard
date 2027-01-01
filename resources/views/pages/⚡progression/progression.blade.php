<div wire:poll.10s class="mx-auto max-w-3xl space-y-4">
    <x-page-header :title="__('dashboard.progression.title')" :help="__('dashboard.progression.help')" />

    <x-progression :$professions :$income>{{ __('dashboard.progression.no_profession') }}</x-progression>
</div>

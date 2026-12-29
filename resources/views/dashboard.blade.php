<x-layouts::app :title="__('dashboard.title')">
    <h1 class="text-xl font-semibold">{{ __('dashboard.welcome', ['name' => auth()->user()->name]) }}</h1>
</x-layouts::app>

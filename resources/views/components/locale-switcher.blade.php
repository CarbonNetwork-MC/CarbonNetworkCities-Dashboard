<form method="POST" action="{{ route('locale.update') }}" aria-label="{{ __('dashboard.language') }}" {{ $attributes->class('flex gap-1') }}>
    @csrf
    @foreach (config('app.available_locales') as $locale)
        <button
            name="locale"
            value="{{ $locale }}"
            @if ($locale === app()->getLocale()) aria-current="true" @endif
            @class([
                'cursor-pointer rounded px-2 py-1 text-xs font-semibold uppercase',
                'bg-green-700 text-white' => $locale === app()->getLocale(),
                'text-gray-400 hover:text-green-500' => $locale !== app()->getLocale(),
            ])
        >{{ $locale }}</button>
    @endforeach
</form>

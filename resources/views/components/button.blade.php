<button {{ $attributes->merge(['type' => 'submit'])->class('w-full cursor-pointer rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-green-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-green-300') }}>
    {{ $slot }}
</button>

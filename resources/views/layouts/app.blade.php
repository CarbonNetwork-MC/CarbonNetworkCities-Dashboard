<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        {{-- Runs before the page is drawn, so dark mode does not flash. --}}
        <script>document.documentElement.classList.toggle('dark', localStorage.getItem('dark') === 'true')</script>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @livewireStyles
    </head>
    <body x-data="appLayout" class="min-h-dvh bg-gray-200 font-sans text-gray-900 antialiased lg:flex dark:bg-gray-900 dark:text-gray-100">
        {{-- Guests can open the health page, which has no menu. --}}
        @auth
            <x-sidebar />
        @endauth

        <main class="min-w-0 flex-1 p-4">
            {{ $slot }}
        </main>

        <x-toaster-hub />

        @livewireScripts
    </body>
</html>

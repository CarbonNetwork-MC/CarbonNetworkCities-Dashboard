<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ isset($title) ? $title.' - ' : '' }}{{ config('app.name') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="auth-background min-h-dvh font-sans antialiased">
        <main class="flex min-h-dvh w-full flex-col bg-carbon-950 px-6 py-10 text-white sm:w-96">
            <x-logo class="text-center" />

            <h1 class="mt-16 text-center font-raleway text-3xl font-black uppercase">{{ $title }}</h1>

            <div class="mx-auto mt-12 w-full max-w-sm space-y-6 font-raleway font-semibold">
                @session('status')
                    <x-alert>{{ $value }}</x-alert>
                @endsession

                {{ $slot }}
            </div>

            <x-locale-switcher class="mt-auto justify-center pt-10" />
        </main>
    </body>
</html>

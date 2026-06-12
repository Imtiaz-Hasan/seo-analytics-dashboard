<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'SEO Analytics') }}</title>

        {{-- Analytics bar-chart favicon (inline SVG, theme-agnostic). --}}
        <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%236366f1'/%3E%3Cg fill='white'%3E%3Crect x='5' y='12' width='3' height='7' rx='1'/%3E%3Crect x='10.5' y='8' width='3' height='11' rx='1'/%3E%3Crect x='16' y='5' width='3' height='14' rx='1'/%3E%3C/g%3E%3C/svg%3E">

        <script>
            if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        </script>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased h-full text-gray-900 dark:text-gray-100">
        <div class="app-bg min-h-full flex flex-col">
            @include('layouts.navigation')

            @if (config('seo.demo_mode'))
                <div class="bg-gradient-to-r from-amber-400 to-orange-400 text-amber-950 text-sm text-center py-2 px-4 font-medium">
                    ✨ Demo mode - showing generated sample data. Connect Google Search Console (disable <code class="font-mono">DEMO_MODE</code>) to track your own sites.
                </div>
            @endif

            @isset($header)
                <header class="border-b border-gray-200/70 dark:border-white/5">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">{{ $header }}</div>
                </header>
            @endisset

            <main class="flex-1">
                <x-flash />
                {{ $slot }}
            </main>

            <footer class="border-t border-gray-200/70 dark:border-white/5 mt-10">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm text-gray-500 dark:text-gray-400">
                    <p>{{ config('app.name') }} - open-source, self-hosted SEO analytics.</p>
                    <a href="https://github.com" class="hover:text-indigo-600 dark:hover:text-indigo-400 font-medium">View source on GitHub →</a>
                </div>
            </footer>
        </div>
    </body>
</html>

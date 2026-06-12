<x-app-layout>
    <x-slot name="header">
        <h2 class="font-bold text-2xl text-gray-900 dark:text-white tracking-tight">Dashboard</h2>
    </x-slot>

    <div class="py-16">
        <div class="max-w-lg mx-auto px-4 sm:px-6 lg:px-8">
            <div class="card p-10 text-center animate-rise">
                <span class="mx-auto grid place-items-center h-16 w-16 rounded-2xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4v16h16M8 13v4M13 9v8M18 5v12"/></svg>
                </span>
                <h3 class="mt-6 text-lg font-bold text-gray-900 dark:text-white">No sites connected yet</h3>
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    Connect your Google account and add a Search Console property to start pulling SEO metrics into your dashboard.
                </p>
                <a href="{{ route('sites.index') }}" class="btn-primary mt-6">
                    Connect a site
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>
